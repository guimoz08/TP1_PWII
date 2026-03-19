<?php
$tipo_requerido = 'funcionario';
require_once 'auth.php';
require_once 'config.php';

$total_pendentes = 0; $total_pautas = 0;

$res = $conn->query("SELECT COUNT(*) as t FROM pedidos_matricula WHERE estado = 'pendente'"); if ($res) $total_pendentes = $res->fetch_assoc()['t'];
$res = $conn->query("SELECT COUNT(*) as t FROM pautas"); if ($res) $total_pautas = $res->fetch_assoc()['t'];

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Funcionário — IPCA</title>
    <style>
        :root { --blue:#1565c0; --purple:#7b1fa2; --line:#dbe7f6; }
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
            max-width: 920px;
            padding: 28px 24px;
            border-radius: 22px;
            background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(237,243,255,0.98) 100%);
            border: 1px solid var(--line);
            box-shadow: 0 18px 40px rgba(24, 73, 137, 0.1);
        }
        .welcome .eyebrow { display: inline-block; margin-bottom: 10px; padding: 6px 12px; border-radius: 999px; background: rgba(21, 101, 192, 0.1); color: #0d47a1; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        .welcome h2 { font-size: 30px; color: #0d47a1; margin-bottom: 8px; }
        .welcome p { color: #5f6b7a; font-size: 15px; }
        .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 18px; margin-bottom: 38px; width: 100%; max-width: 920px; }
        .stat { background: rgba(255,255,255,0.94); padding: 24px 22px; border-radius: 18px; box-shadow: 0 12px 28px rgba(0,0,0,0.08); text-align: left; min-width: 130px; border: 1px solid #e7eef8; }
        .stat span { display: block; font-size: 40px; font-weight: bold; color: #1976d2; line-height: 1; margin-bottom: 10px; }
        .stat span.alerta { color: #e65100; }
        .stat small { color: #6b7280; font-size: 13px; }
        .cards { display: grid; gap: 18px; justify-content: center; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); max-width: 920px; width: 100%; }
        .card { background: rgba(255,255,255,0.94); border-radius: 18px; box-shadow: 0 14px 30px rgba(0,0,0,0.09); padding: 28px 24px; min-height: 190px; text-align: left; text-decoration: none; color: #333; transition: transform 0.2s, box-shadow 0.2s; border: 1px solid #edf2fb; border-top: 5px solid #1976d2; }
        .card:hover { transform: translateY(-6px); box-shadow: 0 18px 34px rgba(0,0,0,0.14); }
        .card .icon { font-size: 38px; margin-bottom: 18px; display: block; }
        .card h3 { font-size: 16px; margin-bottom: 8px; color: #1f2937; }
        .card p { font-size: 13px; color: #6b7280; line-height: 1.5; }
        .card:nth-child(2) { border-top-color: #7b1fa2; }
        .badge-alerta { display: inline-block; background: #e65100; color: white; font-size: 11px; padding: 2px 7px; border-radius: 10px; margin-left: 5px; }
    </style>
</head>
<body>
<header>
    <h1 class="brand-title"><small>Instituto Politécnico do Cávado e do Ave</small><strong>Serviços Académicos</strong></h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <div class="welcome">
        <div class="eyebrow">Portal Interno</div>
        <h2>Bem-vindo, <?php echo htmlspecialchars($_SESSION['login']); ?>!</h2>
        <p>Área institucional para matrículas, pautas e gestão de decisões académicas</p>
    </div>
    <div class="stats">
        <div class="stat"><span class="<?php echo $total_pendentes > 0 ? 'alerta' : ''; ?>"><?php echo $total_pendentes; ?></span><small>Pedidos pendentes</small></div>
        <div class="stat"><span><?php echo $total_pautas; ?></span><small>Pautas criadas</small></div>
    </div>
    <div class="cards">
        <a href="gerir_pedidos.php" class="card">
            <span class="icon">📋</span>
            <h3>Pedidos de Matrícula <?php if ($total_pendentes > 0): ?><span class="badge-alerta"><?php echo $total_pendentes; ?></span><?php endif; ?></h3>
            <p>Aprovar ou rejeitar pedidos</p>
        </a>
        <a href="gerir_alunos.php" class="card">
            <span class="icon">👥</span>
            <h3>Gerir Alunos</h3>
            <p>Editar ou remover alunos matriculados</p>
        </a>
        <a href="pautas.php" class="card">
            <span class="icon">📊</span>
            <h3>Pautas de Avaliação</h3>
            <p>Criar pautas e lançar notas</p>
        </a>
    </div>
</div>
</body>
</html>
