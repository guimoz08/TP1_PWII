<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$res = $conn->query("
    SELECT c.id_curso, c.nome_curso, d.nome_disc, d.ano, d.semestre
    FROM cursos c
    LEFT JOIN disciplinas d ON d.id_curso = c.id_curso
    ORDER BY c.nome_curso ASC, d.ano ASC, d.semestre ASC, d.nome_disc ASC
");
if (!$res) die("Erro: " . $conn->error);

$plano = [];
while ($row = $res->fetch_assoc()) {
    $id = (int)$row['id_curso'];
    if (!isset($plano[$id])) {
        $plano[$id] = ['nome_curso' => $row['nome_curso'], 'anos' => []];
    }
    if ($row['nome_disc'] !== null) {
        $ano = (int)$row['ano'];
        $sem = (int)$row['semestre'];
        $plano[$id]['anos'][$ano][$sem][] = $row['nome_disc'];
    }
}

$conn->close();

$total_cursos      = count($plano);
$total_disciplinas = 0;
foreach ($plano as $c) {
    foreach ($c['anos'] as $sems) {
        foreach ($sems as $discs) {
            $total_disciplinas += count($discs);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Plano de Estudos — IPCA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e8f5e9 0%, #e3f2fd 100%); min-height: 100vh; }
        header { background: #2e7d32; color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        header h1 { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }
        h2 { color: #1b5e20; margin-bottom: 20px; font-size: 22px; }
        .stats { display: flex; gap: 20px; margin-bottom: 35px; justify-content: center; }
        .stat { background: white; padding: 22px 40px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); text-align: center; min-width: 150px; }
        .stat span { display: block; font-size: 42px; font-weight: bold; color: #4CAF50; line-height: 1; margin-bottom: 6px; }
        .stat small { color: #888; font-size: 13px; }
        .curso-card { background: white; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 750px; margin-bottom: 25px; overflow: hidden; }
        .curso-header { background: #2e7d32; color: white; padding: 16px 22px; display: flex; align-items: center; justify-content: space-between; }
        .curso-header h3 { font-size: 16px; }
        .curso-header .badge { background: rgba(255,255,255,0.2); padding: 3px 10px; border-radius: 10px; font-size: 12px; }
        .ano-bloco { border-bottom: 1px solid #f0f0f0; }
        .ano-bloco:last-child { border-bottom: none; }
        .ano-titulo { background: #f1f8e9; padding: 10px 22px; font-weight: bold; color: #2e7d32; font-size: 14px; border-bottom: 1px solid #e8f5e9; }
        .semestre-bloco { padding: 12px 22px; border-bottom: 1px dashed #f0f0f0; }
        .semestre-bloco:last-child { border-bottom: none; }
        .semestre-titulo { font-size: 12px; font-weight: bold; color: #888; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; }
        .disc-list { display: flex; flex-wrap: wrap; gap: 8px; }
        .disc-tag { background: #e8f5e9; color: #1b5e20; padding: 5px 12px; border-radius: 20px; font-size: 13px; border: 1px solid #c8e6c9; }
        .sem-disciplinas { color: #bbb; font-size: 13px; font-style: italic; padding: 16px 22px; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>
<header>
    <h1>📋 Plano de Estudos</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Plano de Estudos</h2>

    <div class="stats">
        <div class="stat"><span><?php echo $total_cursos; ?></span><small>Curso(s)</small></div>
        <div class="stat"><span><?php echo $total_disciplinas; ?></span><small>Disciplina(s)</small></div>
    </div>

    <?php if (empty($plano)): ?>
        <p style="color:#888;">Não há cursos registados. <a href="cursos.php">Cria um curso</a>.</p>
    <?php else: ?>
        <?php foreach ($plano as $c): ?>
        <div class="curso-card">
            <div class="curso-header">
                <h3>🎓 <?php echo htmlspecialchars($c['nome_curso']); ?></h3>
                <span class="badge"><?php echo $total_disciplinas; ?> disc.</span>
            </div>

            <?php if (empty($c['anos'])): ?>
                <p class="sem-disciplinas">Sem disciplinas associadas.</p>
            <?php else: ?>
                <?php foreach ($c['anos'] as $ano => $semestres): ?>
                <div class="ano-bloco">
                    <div class="ano-titulo">📅 <?php echo $ano; ?>º Ano</div>
                    <?php foreach ($semestres as $sem => $discs): ?>
                    <div class="semestre-bloco">
                        <div class="semestre-titulo">📖 <?php echo $sem; ?>º Semestre</div>
                        <div class="disc-list">
                            <?php foreach ($discs as $disc): ?>
                                <span class="disc-tag"><?php echo htmlspecialchars($disc); ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Gestor</a>
        <a href="cursos.php">🎓 Gerir Cursos</a>
        <a href="disciplinas.php">📚 Gerir Disciplinas</a>
    </div>
</div>
</body>
</html>