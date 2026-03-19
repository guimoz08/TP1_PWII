<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$total_cursos = 0; $total_alunos = 0; $total_fichas_pendentes = 0;

$res = $conn->query("SELECT COUNT(*) as t FROM cursos");                                        if ($res) $total_cursos           = $res->fetch_assoc()['t'];
$res = $conn->query("SELECT COUNT(*) as t FROM alunos WHERE conta_ativa = 1");                  if ($res) $total_alunos           = $res->fetch_assoc()['t'];
$res = $conn->query("SELECT COUNT(*) as t FROM fichas_aluno WHERE estado = 'submetida'");       if ($res) $total_fichas_pendentes = $res->fetch_assoc()['t'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gestor Pedagógico — IPCA</title>
    <style>
        :root { --green:#2e7d32; --blue:#1565c0; --soft:#f3faf5; --line:#dce9df; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(76, 175, 80, 0.16), transparent 32%),
                radial-gradient(circle at bottom right, rgba(21, 101, 192, 0.12), transparent 28%),
                linear-gradient(135deg, #edf7ef 0%, #f4f9ff 100%);
            min-height: 100vh;
        }
        header { background: linear-gradient(135deg, #2f7d32 0%, #25652a 100%); color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 24px rgba(33, 80, 43, 0.18); }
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
            max-width: 980px;
            padding: 28px 24px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(239,248,241,0.98) 100%);
            border: 1px solid var(--line);
            box-shadow: 0 18px 40px rgba(34, 85, 48, 0.1);
        }
        .welcome .eyebrow { display: inline-block; margin-bottom: 10px; padding: 6px 12px; border-radius: 999px; background: rgba(46, 125, 50, 0.1); color: #25652a; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .welcome h2 { font-size: 30px; color: #1b5e20; margin-bottom: 8px; }
        .welcome p { color: #5f6b63; font-size: 15px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 18px; margin-bottom: 38px; width: 100%; max-width: 980px; }
        .stat { background: rgba(255,255,255,0.92); padding: 24px 22px; border-radius: 18px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); text-align: left; min-width: 130px; border: 1px solid #e5efe7; }
        .stat span { display: block; font-size: 40px; font-weight: bold; color: #4CAF50; line-height: 1; margin-bottom: 10px; }
        .stat span.alerta { color: #e65100; }
        .stat small { color: #6b7280; font-size: 13px; }
        .cards { display: grid; gap: 18px; justify-content: center; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); max-width: 980px; width: 100%; }
        .card { background: rgba(255,255,255,0.94); border-radius: 18px; box-shadow: 0 14px 30px rgba(0,0,0,0.09); padding: 28px 24px; min-height: 190px; text-align: left; text-decoration: none; color: #333; transition: transform 0.2s, box-shadow 0.2s; border: 1px solid #edf3ee; border-top: 5px solid #4CAF50; }
        .card:hover { transform: translateY(-6px); box-shadow: 0 18px 34px rgba(0,0,0,0.14); }
        .card .icon { font-size: 38px; margin-bottom: 18px; display: block; }
        .card h3 { font-size: 16px; margin-bottom: 8px; color: #1f2937; }
        .card p { font-size: 13px; color: #6b7280; line-height: 1.5; }
        .card:nth-child(2) { border-top-color: #1976d2; }
        .card:nth-child(3) { border-top-color: #f57c00; }
        .card:nth-child(4) { border-top-color: #7b1fa2; }
        .card:nth-child(5) { border-top-color: #c62828; }
        .badge-alerta { display: inline-block; background: #e65100; color: white; font-size: 11px; padding: 2px 7px; border-radius: 10px; margin-left: 5px; }
    </style>
</head>
<body>
<header>
    <h1 class="brand-title"><small>Instituto Politécnico do Cávado e do Ave</small><strong>Gestão Pedagógica</strong></h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <div class="welcome">
        <div class="eyebrow">Portal Interno</div>
        <h2>Bem-vindo, <?php echo htmlspecialchars($_SESSION['login']); ?>!</h2>
        <p>Área institucional para gestão de cursos, alunos e validação académica</p>
    </div>
    <div class="stats">
        <div class="stat"><span><?php echo $total_cursos; ?></span><small>Curso(s)</small></div>
        <div class="stat"><span><?php echo $total_alunos; ?></span><small>Aluno(s) ativos</small></div>
        <div class="stat">
            <span class="<?php echo $total_fichas_pendentes > 0 ? 'alerta' : ''; ?>"><?php echo $total_fichas_pendentes; ?></span>
            <small>Fichas p/ validar</small>
        </div>
    </div>
    <div class="cards">
        <a href="cursos.php" class="card">
            <span class="icon">🎓</span>
            <h3>Gerir Cursos</h3>
            <p>Criar e remover cursos</p>
        </a>
        <a href="disciplinas.php" class="card">
            <span class="icon">📚</span>
            <h3>Gerir Disciplinas</h3>
            <p>Adicionar e remover disciplinas</p>
        </a>
        <a href="plano_estudos.php" class="card">
            <span class="icon">📋</span>
            <h3>Plano de Estudos</h3>
            <p>Ver cursos e disciplinas</p>
        </a>
        <a href="consultar_alunos.php" class="card">
            <span class="icon">👥</span>
            <h3>Consultar Alunos</h3>
            <p>Visualizar alunos ativos matriculados</p>
        </a>
        <a href="validar_fichas.php" class="card">
            <span class="icon">📝</span>
            <h3>Validar Fichas
                <?php if ($total_fichas_pendentes > 0): ?>
                    <span class="badge-alerta"><?php echo $total_fichas_pendentes; ?></span>
                <?php endif; ?>
            </h3>
            <p>Aprovar ou rejeitar fichas de aluno</p>
        </a>
    </div>
</div>
</body>
</html>
