<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    $id_ficha    = (int)$_POST['id_ficha'];
    $action      = $_POST['action'];
    $observacoes = trim($_POST['observacoes'] ?? "");
    $validado_por = $_SESSION['login'];
    $estado      = $action === 'aprovar' ? 'aprovada' : 'rejeitada';

    $stmt = $conn->prepare("UPDATE fichas_aluno SET estado=?, observacoes=?, validado_por=?, data_validacao=NOW() WHERE id_ficha=?");
    $stmt->bind_param("sssi", $estado, $observacoes, $validado_por, $id_ficha);
    if ($stmt->execute()) {
        $mensagem = $estado === 'aprovada'
            ? "<div class='msg sucesso'>✅ Ficha aprovada! O aluno já pode submeter pedido de matrícula.</div>"
            : "<div class='msg sucesso'>✅ Ficha rejeitada com registo.</div>";
    } else {
        $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
    }
    $stmt->close();
}

$fichas = [];
$res = $conn->query("
    SELECT f.*, a.nome, a.email_pessoal, c.nome_curso
    FROM fichas_aluno f
    LEFT JOIN alunos a ON (a.login = f.login OR a.email_pessoal = f.login)
    LEFT JOIN cursos c ON c.id_curso = f.id_curso
    ORDER BY FIELD(f.estado,'submetida','rascunho','rejeitada','aprovada'), f.updated_at DESC
");
if ($res) while ($row = $res->fetch_assoc()) $fichas[] = $row;

$conn->close();

$estado_label = [
    'rascunho'  => ['texto' => 'Rascunho',         'cor' => '#888'],
    'submetida' => ['texto' => 'Aguarda aprovação', 'cor' => '#e65100'],
    'aprovada'  => ['texto' => 'Aprovada',          'cor' => '#2e7d32'],
    'rejeitada' => ['texto' => 'Rejeitada',          'cor' => '#c62828'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Validar Fichas — IPCA</title>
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
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 800px; margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 15px; padding-bottom: 12px; border-bottom: 1px solid #eee; flex-wrap: wrap; gap: 10px; }
        .aluno-info h3 { font-size: 16px; color: #222; margin-bottom: 4px; }
        .aluno-info p { font-size: 13px; color: #888; }
        .estado-badge { display: inline-block; padding: 4px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .dados-ficha { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; margin-bottom: 15px; }
        .dado { font-size: 13px; color: #555; }
        .dado strong { color: #333; display: block; margin-bottom: 2px; }
        .foto { width: 70px; height: 70px; object-fit: cover; border-radius: 8px; border: 2px solid #ddd; }
        .form-decisao { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .form-decisao textarea { flex: 1; min-width: 200px; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 13px; resize: vertical; min-height: 60px; }
        .form-decisao textarea:focus { outline: none; border-color: #4CAF50; }
        .btn-aprovar { background: #2e7d32; color: white; padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: bold; }
        .btn-aprovar:hover { background: #1b5e20; }
        .btn-rejeitar { background: #c62828; color: white; padding: 10px 18px; border: none; border-radius: 6px; cursor: pointer; font-size: 13px; font-weight: bold; }
        .btn-rejeitar:hover { background: #b71c1c; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 800px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .obs-box { background: #fff8e1; border-left: 4px solid #f9a825; padding: 10px 14px; border-radius: 6px; font-size: 13px; color: #555; margin-bottom: 12px; }
        .auditoria { font-size: 12px; color: #aaa; margin-top: 10px; }
        .empty { color: #aaa; text-align: center; padding: 30px; font-size: 14px; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #388e3c; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #2e7d32; }
    </style>
</head>
<body>
<header>
    <h1>📝 Validar Fichas de Aluno</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Fichas de Aluno</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if (empty($fichas)): ?>
        <div class="card"><p class="empty">Não há fichas registadas.</p></div>
    <?php else: ?>
        <?php foreach ($fichas as $f): ?>
        <div class="card">
            <div class="card-header">
                <div class="aluno-info">
                    <h3>👤 <?php echo htmlspecialchars($f['nome']); ?></h3>
                    <p>Email: <?php echo htmlspecialchars($f['email_pessoal'] ?? $f['login']); ?></p>
                </div>
                <span class="estado-badge" style="background:<?php echo $estado_label[$f['estado']]['cor']; ?>">
                    <?php echo $estado_label[$f['estado']]['texto']; ?>
                </span>
            </div>

            <div class="dados-ficha">
                <?php if ($f['foto']): ?>
                <div class="dado"><img src="<?php echo htmlspecialchars($f['foto']); ?>" class="foto" alt="Foto"></div>
                <?php endif; ?>
                <div class="dado"><strong>Curso Pretendido</strong><?php echo htmlspecialchars($f['nome_curso'] ?? '—'); ?></div>
                <div class="dado"><strong>Morada</strong><?php echo htmlspecialchars($f['morada']); ?></div>
                <div class="dado"><strong>Cód. Postal</strong><?php echo htmlspecialchars($f['codigo_postal']); ?></div>
                <div class="dado"><strong>Nacionalidade</strong><?php echo htmlspecialchars($f['nacionalidade']); ?></div>
                <div class="dado"><strong>Submetido em</strong><?php echo date('d/m/Y H:i', strtotime($f['updated_at'])); ?></div>
            </div>

            <?php if ($f['observacoes'] && $f['estado'] !== 'submetida'): ?>
                <div class="obs-box">💬 <strong>Observações:</strong> <?php echo htmlspecialchars($f['observacoes']); ?></div>
            <?php endif; ?>

            <?php if ($f['estado'] === 'submetida'): ?>
            <form method="POST" action="">
                <input type="hidden" name="id_ficha" value="<?php echo $f['id_ficha']; ?>">
                <div class="form-decisao">
                    <textarea name="observacoes" placeholder="Observações / justificação (opcional)..."></textarea>
                    <button type="submit" name="action" value="aprovar" class="btn-aprovar">✅ Aprovar</button>
                    <button type="submit" name="action" value="rejeitar" class="btn-rejeitar" onclick="return confirm('Tens a certeza que queres rejeitar esta ficha?')">❌ Rejeitar</button>
                </div>
            </form>
            <?php elseif ($f['validado_por']): ?>
                <p class="auditoria">🔍 Validado por <strong><?php echo htmlspecialchars($f['validado_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($f['data_validacao'])); ?></p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Gestor</a>
    </div>
</div>
</body>
</html>
