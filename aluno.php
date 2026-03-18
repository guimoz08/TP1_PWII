<?php
$tipo_requerido = 'aluno';
require_once 'auth.php';
require_once 'config.php';

$login = $_SESSION['login'];

$aluno = null;
$res = $conn->query("SELECT * FROM alunos WHERE login = '$login'");
if ($res) $aluno = $res->fetch_assoc();

// Curso matriculado
$matricula = null;
$res = $conn->query("SELECT m.*, c.nome_curso FROM matriculas m INNER JOIN cursos c ON c.id_curso = m.id_curso WHERE m.login = '$login'");
if ($res) $matricula = $res->fetch_assoc();

// Foto da ficha — procura pela ficha ligada ao aluno (email escolar ou pessoal)
$foto = null;
$res = $conn->query("
    SELECT f.foto FROM fichas_aluno f
    INNER JOIN alunos a ON (f.login = a.login OR f.login = a.email_pessoal)
    WHERE a.login = '$login'
    AND f.foto IS NOT NULL AND f.foto != '' AND f.foto != '0'
    LIMIT 1
");
if ($res) { $row = $res->fetch_assoc(); $foto = $row ? ($row['foto'] ?? null) : null; }

// Disciplinas
$disciplinas = [];
$res = $conn->query("
    SELECT d.nome_disc, d.ano, d.semestre
    FROM disciplinas d
    INNER JOIN matriculas m ON m.id_curso = d.id_curso
    WHERE m.login = '$login'
    ORDER BY d.ano, d.semestre, d.nome_disc
");
if ($res) while ($row = $res->fetch_assoc()) $disciplinas[] = $row;

// Notas do aluno agrupadas por ano/semestre
$notas = [];
$res = $conn->query("
    SELECT d.nome_disc, d.ano, d.semestre, n.nota, p.ano_letivo, p.epoca
    FROM notas n
    INNER JOIN pautas p ON p.id_pauta = n.id_pauta
    INNER JOIN disciplinas d ON d.id_disc = p.id_disc
    WHERE n.login = '$login'
    AND n.nota IS NOT NULL
    ORDER BY d.ano, d.semestre, d.nome_disc
");
if ($res) while ($row = $res->fetch_assoc()) $notas[] = $row;
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Área do Aluno — IPCA</title>
    <style>
        :root { --blue:#1565c0; --line:#dbe7f6; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(21, 101, 192, 0.16), transparent 32%),
                radial-gradient(circle at bottom right, rgba(123, 31, 162, 0.12), transparent 28%),
                linear-gradient(135deg, #eef6ff 0%, #f6f1fb 100%);
            min-height: 100vh;
        }
        header { background: linear-gradient(135deg, #1565c0 0%, #0d47a1 100%); color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 24px rgba(13, 71, 161, 0.18); }
        header h1 { font-size: 20px; }
        .brand-title { display: flex; flex-direction: column; gap: 3px; }
        .brand-title small { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.82; }
        .brand-title strong { font-size: 19px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 42px 20px 56px; }
        .welcome {
            text-align: center;
            margin-bottom: 28px;
            width: 100%;
            max-width: 780px;
            padding: 28px 24px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(237,243,255,0.98) 100%);
            border: 1px solid var(--line);
            box-shadow: 0 18px 40px rgba(24, 73, 137, 0.1);
        }
        .welcome .eyebrow { display: inline-block; margin-bottom: 10px; padding: 6px 12px; border-radius: 999px; background: rgba(21, 101, 192, 0.1); color: #0d47a1; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .welcome h2 { font-size: 30px; color: #0d47a1; margin-bottom: 8px; }
        .welcome p { color: #5f6b7a; font-size: 15px; }
        .dados-inst { background: rgba(255,255,255,0.95); border-radius: 18px; padding: 24px 25px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); max-width: 780px; width: 100%; margin-bottom: 25px; border: 1px solid #edf2fb; }
        .card-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-bottom: 16px; padding-bottom: 10px; border-bottom: 2px solid #bbdefb; flex-wrap: wrap; }
        .dados-inst h3 { color: #1565c0; font-size: 16px; }
        .dados-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .dado { font-size: 14px; color: #555; }
        .dado strong { color: #333; display: block; margin-bottom: 2px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.4px; }
        .section-title { font-size: 18px; font-weight: bold; color: #1565c0; margin-bottom: 16px; padding-bottom: 8px; border-bottom: 2px solid #bbdefb; width: 100%; max-width: 780px; }
        .disc-semestres { max-width: 780px; width: 100%; margin-bottom: 30px; display: grid; gap: 18px; }
        .semestre-card { background: rgba(255,255,255,0.95); border-radius: 18px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); border: 1px solid #edf2fb; padding: 18px; }
        .semestre-head { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 14px; padding-bottom: 10px; border-bottom: 1px solid #e4ecf9; flex-wrap: wrap; }
        .semestre-head h3 { color: #1565c0; font-size: 15px; }
        .semestre-badge { background: #e3f2fd; color: #1565c0; padding: 5px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .disc-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 14px; width: 100%; }
        .disc-card { background: rgba(255,255,255,0.95); border-left: 4px solid #43a047; border-radius: 14px; padding: 16px 18px; box-shadow: 0 10px 24px rgba(0,0,0,0.07); min-width: 180px; border: 1px solid #edf3ee; }
        .disc-card .disc-nome { font-size: 14px; font-weight: bold; color: #222; }
        .disc-card .disc-meta { font-size: 12px; color: #888; margin-top: 4px; }
        .foto-aluno { width: 100px; height: 100px; object-fit: cover; border-radius: 50%; border: 4px solid #1565c0; display: block; margin: 0 auto 20px auto; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }
        .foto-placeholder { width: 100px; height: 100px; border-radius: 50%; background: #e3f2fd; border: 4px solid #1565c0; display: flex; align-items: center; justify-content: center; font-size: 40px; margin: 0 auto 20px auto; }
        .notas-section { max-width: 780px; width: 100%; margin-bottom: 25px; }
        .notas-section .section-title { margin-bottom: 16px; }
        .ano-bloco { background: rgba(255,255,255,0.95); border-radius: 18px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); margin-bottom: 16px; overflow: hidden; border: 1px solid #edf2fb; }
        .ano-titulo { background: #1565c0; color: white; padding: 10px 18px; font-size: 14px; font-weight: bold; }
        .semestre-bloco { border-bottom: 1px solid #f0f0f0; }
        .semestre-bloco:last-child { border-bottom: none; }
        .semestre-titulo { background: #e3f2fd; padding: 8px 18px; font-size: 12px; font-weight: bold; color: #1565c0; text-transform: uppercase; letter-spacing: 0.5px; }
        .nota-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 18px; border-bottom: 1px solid #f9f9f9; font-size: 14px; }
        .nota-row:last-child { border-bottom: none; }
        .nota-disc { color: #333; }
        .nota-val { font-weight: bold; padding: 3px 12px; border-radius: 12px; font-size: 13px; }
        .nota-aprovado { background: #e8f5e9; color: #2e7d32; }
        .nota-reprovado { background: #ffebee; color: #c62828; }
        .sem-notas { color: #aaa; font-size: 13px; text-align: center; padding: 20px; }
        .nav { display: flex; gap: 12px; margin-top: 4px; flex-wrap: wrap; justify-content: center; }
        .nav a, .btn-inline { background: linear-gradient(135deg, #1976d2 0%, #0d47a1 100%); color: white; padding: 10px 18px; border-radius: 10px; text-decoration: none; font-size: 14px; box-shadow: 0 10px 20px rgba(21, 101, 192, 0.18); display: inline-block; }
        .nav a:hover { background: #1565c0; }
        .btn-inline:hover { background: #1565c0; }
        @media (max-width: 700px) {
            .dados-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <h1 class="brand-title"><small>Instituto Politécnico do Cávado e do Ave</small><strong>Portal do Aluno</strong></h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($aluno['nome'] ?? $login); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <div class="welcome">
        <div class="eyebrow">Portal Académico</div>
        <h2>Bem-vindo, <?php echo htmlspecialchars(explode(' ', $aluno['nome'] ?? '')[0]); ?>!</h2>
        <p>Consulta os teus dados institucionais, disciplinas e resultados académicos</p>
    </div>

    <!-- Dados institucionais -->
    <div class="dados-inst">
        <div class="card-head">
            <h3>Dados Institucionais</h3>
            <a href="perfil_aluno.php" class="btn-inline">Editar Perfil</a>
        </div>
        <?php if ($foto): ?>
            <img src="<?php echo htmlspecialchars($foto); ?>" class="foto-aluno" alt="Foto do aluno">
        <?php else: ?>
            <div class="foto-placeholder">👤</div>
        <?php endif; ?>
        <div class="dados-grid">
            <div class="dado"><strong>Nº de Aluno</strong><?php echo htmlspecialchars($aluno['num_aluno'] ?? '—'); ?></div>
            <div class="dado"><strong>Email Institucional</strong><?php echo htmlspecialchars($aluno['email'] ?? '—'); ?></div>
            <div class="dado"><strong>Nome Completo</strong><?php echo htmlspecialchars($aluno['nome'] ?? '—'); ?></div>
            <div class="dado"><strong>Curso</strong><?php echo htmlspecialchars($matricula['nome_curso'] ?? '—'); ?></div>
            <?php if ($aluno['telefone']): ?>
            <div class="dado"><strong>Telefone</strong><?php echo htmlspecialchars($aluno['telefone']); ?></div>
            <?php endif; ?>
            <?php if ($aluno['data_nascimento'] && $aluno['data_nascimento'] !== '1900-01-01'): ?>
            <div class="dado"><strong>Data de Nascimento</strong><?php echo date('d/m/Y', strtotime($aluno['data_nascimento'])); ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Disciplinas -->
    <div class="section-title">As Minhas Disciplinas</div>
    <?php if (!empty($disciplinas)): ?>
    <?php
        $disciplinas_por_semestre = [];
        foreach ($disciplinas as $d) {
            $chave = $d['ano'] . '-' . $d['semestre'];
            $disciplinas_por_semestre[$chave]['ano'] = $d['ano'];
            $disciplinas_por_semestre[$chave]['semestre'] = $d['semestre'];
            $disciplinas_por_semestre[$chave]['items'][] = $d;
        }
    ?>
    <div class="disc-semestres">
        <?php foreach ($disciplinas_por_semestre as $grupo): ?>
            <div class="semestre-card">
                <div class="semestre-head">
                    <h3>Ano <?php echo $grupo['ano']; ?> · <?php echo $grupo['semestre']; ?>º Semestre</h3>
                    <span class="semestre-badge"><?php echo count($grupo['items']); ?> disciplina(s)</span>
                </div>
                <div class="disc-grid">
                    <?php foreach ($grupo['items'] as $d): ?>
                        <div class="disc-card">
                            <div class="disc-nome">📖 <?php echo htmlspecialchars($d['nome_disc']); ?></div>
                            <div class="disc-meta">Unidade curricular do <?php echo $d['semestre']; ?>º semestre</div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
        <div class="dados-inst"><p class="sem-notas">Não há disciplinas associadas ao teu curso.</p></div>
    <?php endif; ?>

    <!-- Notas -->
    <div class="section-title">As Minhas Notas</div>
    <?php if (empty($notas)): ?>
        <div class="dados-inst"><p class="sem-notas">Ainda não há notas lançadas.</p></div>
    <?php else:
        // Agrupar por ano e semestre
        $notas_agrupadas = [];
        foreach ($notas as $n) {
            $notas_agrupadas[$n['ano']][$n['semestre']][] = $n;
        }
        ksort($notas_agrupadas);
    ?>
        <div class="notas-section">
        <?php foreach ($notas_agrupadas as $ano => $semestres): ?>
            <div class="ano-bloco">
                <div class="ano-titulo">📅 <?php echo $ano; ?>º Ano</div>
                <?php ksort($semestres); foreach ($semestres as $sem => $disc_notas): ?>
                <div class="semestre-bloco">
                    <div class="semestre-titulo">📖 <?php echo $sem; ?>º Semestre</div>
                    <?php foreach ($disc_notas as $n): ?>
                    <div class="nota-row">
                        <span class="nota-disc"><?php echo htmlspecialchars($n['nome_disc']); ?></span>
                        <?php
                            $nota = (float)$n['nota'];
                            $cls  = $nota >= 10 ? 'nota-aprovado' : 'nota-reprovado';
                        ?>
                        <span class="nota-val <?php echo $cls; ?>"><?php echo number_format($nota, 1); ?> val.</span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
        </div>
    <?php endif; ?>

</div>
</body>
</html>
