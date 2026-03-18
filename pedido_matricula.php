<?php
$tipo_requerido = 'candidato';
require_once 'auth.php';
require_once 'config.php';

$login = $_SESSION['login'];
$mensagem = "";

$aluno = null;
$res = $conn->query("SELECT * FROM alunos WHERE login = '$login' OR email_pessoal = '$login'");
if ($res) $aluno = $res->fetch_assoc();
$login_real = $aluno['login'] ?? $login;

// Verificar ficha aprovada
$ficha = null;
$res = $conn->query("SELECT estado, id_curso FROM fichas_aluno WHERE login = '$login_real'");
if ($res) $ficha = $res->fetch_assoc();

// Pedido existente
$pedido = null;
$res = $conn->query("SELECT p.*, c.nome_curso FROM pedidos_matricula p INNER JOIN cursos c ON c.id_curso = p.id_curso WHERE p.login = '$login_real' ORDER BY p.created_at DESC LIMIT 1");
if ($res) $pedido = $res->fetch_assoc();

// Submeter pedido
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['id_curso'])) {
    $id_curso = (int)$_POST['id_curso'];

    if (!$ficha || $ficha['estado'] !== 'aprovada') {
        $mensagem = "<div class='msg erro'>⚠️ Precisas de ter a ficha aprovada pelo Gestor antes de submeter o pedido.</div>";
    } elseif ($pedido && $pedido['estado'] === 'pendente') {
        $mensagem = "<div class='msg erro'>⚠️ Já tens um pedido pendente.</div>";
    } elseif ($pedido && $pedido['estado'] === 'aprovado') {
        $mensagem = "<div class='msg erro'>⚠️ Já estás matriculado.</div>";
    } elseif ($id_curso > 0) {
        $stmt = $conn->prepare("INSERT INTO pedidos_matricula (login, id_curso) VALUES (?, ?)");
        $stmt->bind_param("si", $login_real, $id_curso);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Pedido submetido! Aguarda aprovação dos Serviços Académicos.</div>";
            $res = $conn->query("SELECT p.*, c.nome_curso FROM pedidos_matricula p INNER JOIN cursos c ON c.id_curso = p.id_curso WHERE p.login = '$login_real' ORDER BY p.created_at DESC LIMIT 1");
            if ($res) $pedido = $res->fetch_assoc();
        } else {
            $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

$cursos = [];
$res = $conn->query("SELECT id_curso, nome_curso FROM cursos ORDER BY nome_curso ASC");
if ($res) while ($row = $res->fetch_assoc()) $cursos[] = $row;

$conn->close();

$estado_label = [
    'pendente'  => ['texto' => 'Pendente',  'cor' => '#e65100', 'icon' => '⏳'],
    'aprovado'  => ['texto' => 'Aprovado',  'cor' => '#2e7d32', 'icon' => '✅'],
    'rejeitado' => ['texto' => 'Rejeitado', 'cor' => '#c62828', 'icon' => '❌'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Pedido de Matrícula — IPCA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e8f5e9 0%, #e3f2fd 100%); min-height: 100vh; }
        header { background: #4CAF50; color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        header h1 { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }
        h2 { color: #1b5e20; margin-bottom: 20px; font-size: 22px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 600px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; }
        label { display: block; margin-bottom: 6px; font-weight: bold; font-size: 14px; color: #333; }
        select { width: 100%; padding: 11px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; margin-bottom: 15px; }
        select:focus { outline: none; border-color: #4CAF50; }
        .btn-submeter { background: #2e7d32; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-submeter:hover { background: #1b5e20; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 600px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .estado-badge { display: inline-block; padding: 5px 16px; border-radius: 12px; font-size: 13px; font-weight: bold; color: white; }
        .pedido-info { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; }
        .pedido-curso { font-size: 16px; font-weight: bold; color: #333; }
        .pedido-data { font-size: 13px; color: #888; margin-top: 4px; }
        .obs-box { background: #fff8e1; border-left: 4px solid #f9a825; padding: 10px 14px; border-radius: 6px; font-size: 13px; color: #555; margin-top: 12px; }
        .auditoria { font-size: 12px; color: #aaa; margin-top: 10px; }
        .bloqueado { text-align: center; padding: 20px; color: #888; font-size: 14px; }
        .bloqueado a { color: #1976d2; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #388e3c; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #2e7d32; }
    </style>
</head>
<body>
<header>
    <h1>📋 Pedido de Matrícula</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($aluno['nome'] ?? $login); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Pedido de Matrícula</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if ($pedido): ?>
    <div class="card">
        <div class="card-title">📋 O Meu Pedido</div>
        <div class="pedido-info">
            <div>
                <div class="pedido-curso">🎓 <?php echo htmlspecialchars($pedido['nome_curso']); ?></div>
                <div class="pedido-data">Submetido em <?php echo date('d/m/Y H:i', strtotime($pedido['created_at'])); ?></div>
            </div>
            <span class="estado-badge" style="background:<?php echo $estado_label[$pedido['estado']]['cor']; ?>">
                <?php echo $estado_label[$pedido['estado']]['icon']; ?> <?php echo $estado_label[$pedido['estado']]['texto']; ?>
            </span>
        </div>
        <?php if ($pedido['observacoes']): ?>
            <div class="obs-box">💬 <strong>Observações:</strong> <?php echo htmlspecialchars($pedido['observacoes']); ?></div>
        <?php endif; ?>
        <?php if ($pedido['decidido_por']): ?>
            <p class="auditoria">🔍 Decidido por <strong><?php echo htmlspecialchars($pedido['decidido_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($pedido['data_decisao'])); ?></p>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if (!$ficha || $ficha['estado'] !== 'aprovada'): ?>
        <div class="card">
            <p class="bloqueado">⚠️ Precisas de ter a <a href="ficha_aluno.php">ficha aprovada pelo Gestor</a> antes de submeter o pedido.</p>
        </div>
    <?php elseif (!$pedido || $pedido['estado'] === 'rejeitado'): ?>
        <div class="card">
            <div class="card-title">➕ Novo Pedido de Matrícula</div>
            <form method="POST" action="">
                <label>Curso pretendido:</label>
                <select name="id_curso" required>
                    <option value="">-- Seleciona um curso --</option>
                    <?php foreach ($cursos as $c): ?>
                        <option value="<?php echo $c['id_curso']; ?>" <?php echo ($ficha && $ficha['id_curso'] == $c['id_curso']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($c['nome_curso']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn-submeter">📤 Submeter Pedido</button>
            </form>
        </div>
    <?php elseif ($pedido['estado'] === 'pendente'): ?>
        <div class="card">
            <p class="bloqueado">⏳ O teu pedido está a aguardar aprovação dos Serviços Académicos.</p>
        </div>
    <?php elseif ($pedido['estado'] === 'aprovado'): ?>
        <div class="card">
            <p class="bloqueado" style="color:#2e7d32;">✅ Matrícula aprovada! Dirije-te aos Serviços Académicos para receber as tuas credenciais institucionais.</p>
        </div>
    <?php endif; ?>

    <div class="nav">
        <a href="candidato.php">🏠 Painel do Candidato</a>
    </div>
</div>
<script>
document.querySelectorAll("form").forEach(function(form) {
    form.addEventListener("submit", function(e) {
        const curso = form.querySelector("select[name=id_curso]");
        if (curso && curso.value === "") {
            e.preventDefault();
            curso.style.borderColor = "#c62828";
            let err = curso.parentNode.querySelector(".erro-js");
            if (!err) { err = document.createElement("span"); err.className = "erro-js"; err.style.cssText = "color:#c62828;font-size:12px;display:block;margin-top:4px;"; curso.parentNode.appendChild(err); }
            err.textContent = "Seleciona um curso.";
        }
    });
});
</script>
</body>
</html>