<?php
$tipo_requerido = 'candidato';
require_once 'auth.php';
require_once 'config.php';

$login = $_SESSION['login'];

$aluno = null;
$res = $conn->query("SELECT * FROM alunos WHERE login = '$login' OR email_pessoal = '$login'");
if ($res) $aluno = $res->fetch_assoc();

$ficha = null;
if ($aluno) {
    $l = $aluno['login'];
    $res2 = $conn->query("SELECT * FROM fichas_aluno WHERE login = '$l'");
    if ($res2) $ficha = $res2->fetch_assoc();
}

$pedido = null;
if ($aluno) {
    $l = $aluno['login'];
    $res3 = $conn->query("SELECT p.*, c.nome_curso FROM pedidos_matricula p INNER JOIN cursos c ON c.id_curso = p.id_curso WHERE p.login = '$l' ORDER BY p.created_at DESC LIMIT 1");
    if ($res3) $pedido = $res3->fetch_assoc();
}

$conn->close();

// Calcular passo atual
$estado_f = $ficha['estado'] ?? null;
$estado_p = $pedido['estado'] ?? null;

// Passo 1: ativo se sem ficha, rascunho ou rejeitada; concluido se submetida ou aprovada
$p1 = (!$ficha || in_array($estado_f, ['rascunho','rejeitada'])) ? 'ativo' : 'concluido';
// Passo 2: ativo se submetida; concluido se aprovada
$p2 = $estado_f === 'submetida' ? 'ativo' : ($estado_f === 'aprovada' ? 'concluido' : '');
// Passo 3: ativo se aprovada e sem pedido/rejeitado; concluido se pendente ou aprovado
$p3 = ($estado_f === 'aprovada' && (!$pedido || $estado_p === 'rejeitado')) ? 'ativo' : (in_array($estado_p, ['pendente','aprovado']) ? 'concluido' : '');
// Passo 4: ativo se pendente; concluido se aprovado
$p4 = $estado_p === 'pendente' ? 'ativo' : ($estado_p === 'aprovado' ? 'concluido' : '');

$estado_ficha_label = [
    'rascunho'  => ['texto' => 'Rascunho',         'cor' => '#888',    'icon' => '📄'],
    'submetida' => ['texto' => 'Aguarda validação', 'cor' => '#e65100', 'icon' => '⏳'],
    'aprovada'  => ['texto' => 'Aprovada',          'cor' => '#2e7d32', 'icon' => '✅'],
    'rejeitada' => ['texto' => 'Rejeitada',         'cor' => '#c62828', 'icon' => '❌'],
];
$estado_pedido_label = [
    'pendente'  => ['texto' => 'Pendente',  'cor' => '#e65100', 'icon' => '⏳'],
    'aprovado'  => ['texto' => 'Aprovado',  'cor' => '#2e7d32', 'icon' => '✅'],
    'rejeitado' => ['texto' => 'Rejeitado', 'cor' => '#c62828', 'icon' => '❌'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Área do Candidato — IPCA</title>
    <style>
        :root { --green:#43a047; --green-dark:#2e7d32; --amber:#f59e0b; --line:#dce9df; }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(76, 175, 80, 0.16), transparent 30%),
                radial-gradient(circle at bottom right, rgba(25, 118, 210, 0.12), transparent 28%),
                linear-gradient(135deg, #edf7ef 0%, #f4f9ff 100%);
            min-height: 100vh;
        }
        header { background: linear-gradient(135deg, #4CAF50 0%, #2e7d32 100%); color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 10px 24px rgba(47, 125, 50, 0.18); }
        header h1 { font-size: 20px; }
        .brand-title { display: flex; flex-direction: column; gap: 3px; }
        .brand-title small { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.82; }
        .brand-title strong { font-size: 19px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px 56px; }
        .welcome {
            text-align: center;
            margin-bottom: 24px;
            width: 100%;
            max-width: 760px;
            padding: 28px 24px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(239,248,241,0.98) 100%);
            border: 1px solid var(--line);
            box-shadow: 0 18px 40px rgba(34, 85, 48, 0.1);
        }
        .welcome .eyebrow { display: inline-block; margin-bottom: 10px; padding: 6px 12px; border-radius: 999px; background: rgba(46, 125, 50, 0.1); color: #25652a; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .welcome h2 { font-size: 28px; color: #1b5e20; margin-bottom: 8px; }
        .welcome p { color: #5f6b63; font-size: 14px; }
        .aviso-temp { background: linear-gradient(135deg, #fff8e1 0%, #fffdf3 100%); border: 1px solid #f7d488; border-radius: 16px; padding: 18px 22px; max-width: 760px; width: 100%; margin-bottom: 26px; font-size: 14px; color: #b45309; text-align: center; box-shadow: 0 10px 24px rgba(245, 158, 11, 0.12); }
        .steps { display: grid; grid-template-columns: repeat(auto-fit, minmax(150px, 1fr)); gap: 14px; max-width: 760px; width: 100%; margin-bottom: 30px; }
        .step { background: rgba(255,255,255,0.94); border-radius: 16px; padding: 18px 14px; text-align: center; box-shadow: 0 10px 24px rgba(0,0,0,0.07); border: 1px solid #e8efea; border-top: 4px solid #ddd; }
        .step.ativo { border-top-color: #4CAF50; }
        .step.concluido { border-top-color: #2e7d32; background: linear-gradient(135deg, #f3faef 0%, #ffffff 100%); }
        .step .num { font-size: 24px; font-weight: bold; color: #bbb; margin-bottom: 8px; }
        .step.ativo .num { color: #4CAF50; }
        .step.concluido .num { color: #2e7d32; }
        .step p { font-size: 12px; color: #555; line-height: 1.45; }
        .card { background: rgba(255,255,255,0.95); padding: 24px 25px; border-radius: 18px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); width: 100%; max-width: 760px; margin-bottom: 20px; border: 1px solid #edf2ee; }
        .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px; padding-bottom: 12px; border-bottom: 1px solid #eee; flex-wrap: wrap; gap: 10px; }
        .card-title { font-size: 16px; font-weight: bold; color: #1f2937; }
        .estado-badge { display: inline-block; padding: 4px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .card-info { font-size: 13px; color: #666; margin-bottom: 8px; }
        .obs-box { background: #fff8e1; border-left: 4px solid #f9a825; padding: 10px 14px; border-radius: 6px; font-size: 13px; color: #555; margin-top: 10px; }
        .auditoria { font-size: 12px; color: #aaa; margin-top: 8px; }
        .btn { display: inline-block; padding: 11px 20px; border-radius: 10px; text-decoration: none; font-size: 14px; font-weight: bold; margin-top: 12px; box-shadow: 0 10px 20px rgba(0,0,0,0.08); }
        .btn-primary { background: #1976d2; color: white; }
        .btn-primary:hover { background: #1565c0; }
        .btn-success { background: #2e7d32; color: white; }
        .btn-success:hover { background: #1b5e20; }
        .aviso-card { text-align: center; padding: 12px; color: #888; font-size: 14px; }
        .aviso-pendente { color: #e65100; font-size: 13px; margin-top: 8px; }
        .aviso-aprovado { color: #2e7d32; font-size: 13px; margin-top: 8px; }
    </style>
</head>
<body>
<header>
    <h1 class="brand-title"><small>Instituto Politécnico do Cávado e do Ave</small><strong>Portal de Candidatura</strong></h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($aluno['nome'] ?? $login); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <div class="welcome">
        <div class="eyebrow">Portal Académico</div>
        <h2>Olá, <?php echo htmlspecialchars(explode(' ', $aluno['nome'] ?? 'Candidato')[0]); ?>!</h2>
        <p>Acompanha aqui o estado do teu processo académico desde a candidatura até à matrícula</p>
    </div>

    <div class="aviso-temp">
        ⚠️ Esta é a tua <strong>conta temporária</strong>. Após aprovação da matrícula receberás as credenciais institucionais para aceder ao portal do aluno.
    </div>

    <!-- Passos -->
    <div class="steps">
        <div class="step <?php echo $p1; ?>">
            <div class="num"><?php echo $p1 === 'concluido' ? '✓' : '1'; ?></div>
            <p>Preencher Ficha</p>
        </div>
        <div class="step <?php echo $p2; ?>">
            <div class="num"><?php echo $p2 === 'concluido' ? '✓' : '2'; ?></div>
            <p>Validação da Ficha</p>
        </div>
        <div class="step <?php echo $p3; ?>">
            <div class="num"><?php echo $p3 === 'concluido' ? '✓' : '3'; ?></div>
            <p>Pedido de Matrícula</p>
        </div>
        <div class="step <?php echo $p4; ?>">
            <div class="num"><?php echo $p4 === 'concluido' ? '✓' : '4'; ?></div>
            <p>Aprovação da Matrícula</p>
        </div>
    </div>

    <!-- Card: Ficha -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📝 Ficha de Candidatura</div>
            <?php if ($ficha): ?>
                <span class="estado-badge" style="background:<?php echo $estado_ficha_label[$estado_f]['cor']; ?>">
                    <?php echo $estado_ficha_label[$estado_f]['icon']; ?> <?php echo $estado_ficha_label[$estado_f]['texto']; ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!$ficha): ?>
            <p class="aviso-card">Ainda não preencheste a tua ficha.</p>
            <a href="ficha_aluno.php" class="btn btn-success">➕ Preencher Ficha</a>

        <?php elseif ($estado_f === 'rascunho'): ?>
            <p class="aviso-card">Tens um rascunho guardado. Submete quando estiver completo.</p>
            <a href="ficha_aluno.php" class="btn btn-primary">✏️ Continuar a Preencher</a>

        <?php elseif ($estado_f === 'submetida'): ?>
            <p class="aviso-pendente">⏳ A tua ficha está a aguardar validação pelo Gestor Pedagógico.</p>
            <a href="ficha_aluno.php" class="btn btn-primary">✏️ Editar Ficha</a>

        <?php elseif ($estado_f === 'rejeitada'): ?>
            <?php if ($ficha['observacoes']): ?>
                <div class="obs-box">💬 <strong>Motivo da rejeição:</strong> <?php echo htmlspecialchars($ficha['observacoes']); ?></div>
            <?php endif; ?>
            <?php if ($ficha['validado_por']): ?>
                <p class="auditoria">Rejeitado por <strong><?php echo htmlspecialchars($ficha['validado_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($ficha['data_validacao'])); ?></p>
            <?php endif; ?>
            <a href="ficha_aluno.php" class="btn btn-primary">✏️ Corrigir e Resubmeter</a>

        <?php elseif ($estado_f === 'aprovada'): ?>
            <?php if ($ficha['validado_por']): ?>
                <p class="auditoria">Aprovado por <strong><?php echo htmlspecialchars($ficha['validado_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($ficha['data_validacao'])); ?></p>
            <?php endif; ?>
            <p class="aviso-aprovado">✅ Ficha aprovada! Podes agora submeter o pedido de matrícula.</p>
        <?php endif; ?>
    </div>

    <!-- Card: Pedido de Matrícula -->
    <div class="card">
        <div class="card-header">
            <div class="card-title">📋 Pedido de Matrícula</div>
            <?php if ($pedido): ?>
                <span class="estado-badge" style="background:<?php echo $estado_pedido_label[$estado_p]['cor']; ?>">
                    <?php echo $estado_pedido_label[$estado_p]['icon']; ?> <?php echo $estado_pedido_label[$estado_p]['texto']; ?>
                </span>
            <?php endif; ?>
        </div>

        <?php if (!$pedido && $estado_f !== 'aprovada'): ?>
            <p class="aviso-card">Disponível após aprovação da ficha pelo Gestor Pedagógico.</p>

        <?php elseif (!$pedido && $estado_f === 'aprovada'): ?>
            <p class="aviso-card">A tua ficha foi aprovada! Já podes submeter o pedido de matrícula.</p>
            <a href="pedido_matricula.php" class="btn btn-success">📤 Submeter Pedido</a>

        <?php elseif ($estado_p === 'pendente'): ?>
            <div class="card-info">Curso: <strong><?php echo htmlspecialchars($pedido['nome_curso']); ?></strong></div>
            <div class="card-info">Submetido em: <?php echo date('d/m/Y H:i', strtotime($pedido['created_at'])); ?></div>
            <p class="aviso-pendente">⏳ O teu pedido está a aguardar aprovação dos Serviços Académicos.</p>

        <?php elseif ($estado_p === 'rejeitado'): ?>
            <div class="card-info">Curso: <strong><?php echo htmlspecialchars($pedido['nome_curso']); ?></strong></div>
            <?php if ($pedido['observacoes']): ?>
                <div class="obs-box">💬 <strong>Motivo da rejeição:</strong> <?php echo htmlspecialchars($pedido['observacoes']); ?></div>
            <?php endif; ?>
            <?php if ($pedido['decidido_por']): ?>
                <p class="auditoria">Decidido por <strong><?php echo htmlspecialchars($pedido['decidido_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($pedido['data_decisao'])); ?></p>
            <?php endif; ?>
            <a href="pedido_matricula.php" class="btn btn-primary">➕ Novo Pedido</a>

        <?php elseif ($estado_p === 'aprovado'): ?>
            <div class="card-info">Curso: <strong><?php echo htmlspecialchars($pedido['nome_curso']); ?></strong></div>
            <?php if ($pedido['decidido_por']): ?>
                <p class="auditoria">Aprovado por <strong><?php echo htmlspecialchars($pedido['decidido_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($pedido['data_decisao'])); ?></p>
            <?php endif; ?>
            <p class="aviso-aprovado">✅ Matrícula aprovada! Dirije-te aos Serviços Académicos para receber as tuas credenciais institucionais.</p>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
