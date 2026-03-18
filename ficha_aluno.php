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

$ficha = null;
$res = $conn->query("SELECT * FROM fichas_aluno WHERE login = '$login_real'");
if ($res) $ficha = $res->fetch_assoc();

// Carregar cursos
$cursos = [];
$res = $conn->query("SELECT id_curso, nome_curso FROM cursos ORDER BY nome_curso ASC");
if ($res) while ($row = $res->fetch_assoc()) $cursos[] = $row;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action        = $_POST['action'] ?? 'guardar';
    $morada        = trim($_POST['morada'] ?? "");
    $codigo_postal = trim($_POST['codigo_postal'] ?? "");
    $nacionalidade = trim($_POST['nacionalidade'] ?? "");
    $data_nasc     = trim($_POST['data_nascimento'] ?? "");
    $telefone      = trim($_POST['telefone'] ?? "");
    $id_curso      = (int)($_POST['id_curso'] ?? 0);
    $estado        = ($action === 'submeter') ? 'submetida' : 'rascunho';

    if ($morada && $codigo_postal && $nacionalidade && $data_nasc && $telefone && $id_curso > 0) {

        // --- Upload da foto ---
        $foto = ($ficha && !empty($ficha['foto']) && $ficha['foto'] !== '0') ? $ficha['foto'] : null;

        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                $mensagem = "<div class='msg erro'>⚠️ Apenas JPG ou PNG são aceites.</div>";
            } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                $mensagem = "<div class='msg erro'>⚠️ A foto não pode ter mais de 2MB.</div>";
            } else {
                $dir_abs = str_replace('\\', '/', __DIR__) . '/uploads/fotos/';
                if (!is_dir($dir_abs)) mkdir($dir_abs, 0755, true);
                $nome_ficheiro = preg_replace('/[^a-zA-Z0-9_]/', '_', $login_real) . '_' . time() . '.' . $ext;
                if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir_abs . $nome_ficheiro)) {
                    $foto = 'uploads/fotos/' . $nome_ficheiro;
                } else {
                    $mensagem = "<div class='msg erro'>⚠️ Erro ao guardar a foto.</div>";
                }
            }
        }

        // --- Guardar na BD ---
        if (!$mensagem) {
            $stmt_a = $conn->prepare("UPDATE alunos SET data_nascimento=?, telefone=? WHERE login=?");
            $stmt_a->bind_param("sss", $data_nasc, $telefone, $login_real);
            $stmt_a->execute();
            $stmt_a->close();

            if ($ficha) {
                // UPDATE — ficha já existe
                $stmt = $conn->prepare("UPDATE fichas_aluno SET morada=?, codigo_postal=?, nacionalidade=?, foto=?, id_curso=?, estado=? WHERE login=?");
                $stmt->bind_param("ssssiss", $morada, $codigo_postal, $nacionalidade, $foto, $id_curso, $estado, $login_real);
            } else {
                // INSERT — primeira vez
                $stmt = $conn->prepare("INSERT INTO fichas_aluno (login, morada, codigo_postal, nacionalidade, foto, id_curso, estado) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->bind_param("sssssis", $login_real, $morada, $codigo_postal, $nacionalidade, $foto, $id_curso, $estado);
            }

            if ($stmt->execute()) {
                $mensagem = $estado === 'submetida'
                    ? "<div class='msg sucesso'>✅ Ficha submetida para validação pelo Gestor!</div>"
                    : "<div class='msg sucesso'>✅ Rascunho guardado!</div>";
                $res = $conn->query("SELECT * FROM fichas_aluno WHERE login = '$login_real'");
                if ($res) $ficha = $res->fetch_assoc();
            } else {
                $mensagem = "<div class='msg erro'>Erro ao guardar: " . $stmt->error . "</div>";
            }
            $stmt->close();
        }

    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos obrigatórios e seleciona um curso.</div>";
    }
}

$conn->close();

$estado_label = [
    'rascunho'  => ['texto' => 'Rascunho',         'cor' => '#888'],
    'submetida' => ['texto' => 'Aguarda validação', 'cor' => '#e65100'],
    'aprovada'  => ['texto' => 'Aprovada',          'cor' => '#2e7d32'],
    'rejeitada' => ['texto' => 'Rejeitada',         'cor' => '#c62828'],
];
$pode_editar = !$ficha || in_array($ficha['estado'], ['rascunho', 'rejeitada', 'submetida']);
$tem_foto    = $ficha && $ficha['foto'] ? '1' : '0';
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Ficha de Candidatura — IPCA</title>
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
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 650px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; display: flex; justify-content: space-between; align-items: center; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-full { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 13px; color: #444; }
        input, select { width: 100%; padding: 10px 13px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus, select:focus { outline: none; border-color: #4CAF50; }
        input.invalido { border-color: #c62828 !important; }
        .erro-js { display: block; color: #c62828; font-size: 12px; margin-top: 4px; }
        .btn-row { display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; }
        .btn-guardar { background: #1976d2; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-guardar:hover { background: #1565c0; }
        .btn-submeter { background: #2e7d32; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-submeter:hover { background: #1b5e20; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 650px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .estado-badge { display: inline-block; padding: 4px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .obs-box { background: #fff8e1; border-left: 4px solid #f9a825; padding: 12px 16px; border-radius: 6px; font-size: 14px; color: #555; margin-top: 15px; }
        .foto-atual { width: 80px; height: 80px; object-fit: cover; border-radius: 50%; border: 3px solid #4CAF50; margin-bottom: 10px; display: block; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #388e3c; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #2e7d32; }
        .bloqueado { text-align: center; padding: 20px; color: #888; font-size: 14px; }
    </style>
</head>
<body>
<header>
    <h1>📝 Ficha de Candidatura</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($aluno['nome'] ?? $login); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Ficha de Candidatura</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if ($ficha): ?>
    <div class="card">
        <div class="card-title">
            Estado da Ficha
            <span class="estado-badge" style="background:<?php echo $estado_label[$ficha['estado']]['cor']; ?>">
                <?php echo $estado_label[$ficha['estado']]['texto']; ?>
            </span>
        </div>
        <?php if ($ficha['foto']): ?>
            <img src="<?php echo htmlspecialchars($ficha['foto']); ?>" class="foto-atual" alt="Foto">
        <?php endif; ?>
        <?php if ($ficha['validado_por']): ?>
            <p style="font-size:13px;color:#888;">Validado por <strong><?php echo htmlspecialchars($ficha['validado_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($ficha['data_validacao'])); ?></p>
        <?php endif; ?>
        <?php if ($ficha['observacoes']): ?>
            <div class="obs-box">💬 <strong>Observações:</strong> <?php echo htmlspecialchars($ficha['observacoes']); ?></div>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <?php if ($ficha && $ficha['estado'] === 'aprovada'): ?>
    <div class="card">
        <p class="bloqueado" style="color:#2e7d32;">✅ Ficha aprovada! Podes agora submeter o pedido de matrícula.</p>
        <br><div style="text-align:center;"><a href="pedido_matricula.php" style="color:#2e7d32;font-weight:bold;">📋 Submeter Pedido de Matrícula →</a></div>
    </div>
    <?php elseif ($pode_editar): ?>
    <div class="card">
        <div class="card-title">✏️ <?php echo $ficha ? 'Editar Ficha' : 'Preencher Ficha'; ?></div>
        <form method="POST" action="" enctype="multipart/form-data" id="formFicha" novalidate>
            <div class="form-grid">
                <div class="form-full">
                    <label>Morada:</label>
                    <input type="text" name="morada" id="morada" value="<?php echo htmlspecialchars($ficha['morada'] ?? ''); ?>" placeholder="Ex: Rua das Flores, 123">
                    <span class="erro-js" id="erro-morada"></span>
                </div>
                <div>
                    <label>Código Postal:</label>
                    <input type="text" name="codigo_postal" id="codigo_postal" value="<?php echo htmlspecialchars($ficha['codigo_postal'] ?? ''); ?>" placeholder="Ex: 4750-000">
                    <span class="erro-js" id="erro-cp"></span>
                </div>
                <div>
                    <label>Nacionalidade:</label>
                    <input type="text" name="nacionalidade" id="nacionalidade" value="<?php echo htmlspecialchars($ficha['nacionalidade'] ?? ''); ?>" placeholder="Ex: Portuguesa">
                    <span class="erro-js" id="erro-nac"></span>
                </div>
                <div>
                    <label>Data de Nascimento:</label>
                    <input type="date" name="data_nascimento" id="data_nascimento" value="<?php echo htmlspecialchars($aluno['data_nascimento'] ?? ''); ?>">
                    <span class="erro-js" id="erro-data"></span>
                </div>
                <div>
                    <label>Telefone:</label>
                    <input type="text" name="telefone" id="telefone" value="<?php echo htmlspecialchars($aluno['telefone'] ?? ''); ?>" placeholder="Ex: 912345678">
                    <span class="erro-js" id="erro-tel"></span>
                </div>
                <div class="form-full">
                    <label>Curso Pretendido:</label>
                    <select name="id_curso" id="id_curso">
                        <option value="">-- Seleciona um curso --</option>
                        <?php foreach ($cursos as $c): ?>
                            <option value="<?php echo $c['id_curso']; ?>" <?php echo (isset($ficha['id_curso']) && $ficha['id_curso'] == $c['id_curso']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($c['nome_curso']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <span class="erro-js" id="erro-curso"></span>
                </div>
                <div class="form-full">
                    <label>Fotografia (JPG/PNG, máx. 2MB):</label>
                    <input type="file" name="foto" id="foto" accept=".jpg,.jpeg,.png">
                    <span class="erro-js" id="erro-foto"></span>
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" name="action" value="guardar" class="btn-guardar">💾 Guardar Rascunho</button>
                <button type="submit" name="action" value="submeter" class="btn-submeter">📤 Submeter para Validação</button>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <div class="nav">
        <a href="candidato.php">🏠 Painel do Candidato</a>
    </div>
</div>

<script>
const temFoto = <?php echo $tem_foto; ?>;

document.getElementById('formFicha') && document.getElementById('formFicha').addEventListener('submit', function(e) {
    let valido = true;

    // Limpar erros anteriores
    document.querySelectorAll('.erro-js').forEach(el => el.textContent = '');
    document.querySelectorAll('input.invalido').forEach(el => el.classList.remove('invalido'));

    function errar(inputId, erroId, msg) {
        const input = document.getElementById(inputId);
        const erro  = document.getElementById(erroId);
        if (input) input.classList.add('invalido');
        if (erro)  erro.textContent = msg;
        valido = false;
    }

    // Campos obrigatórios
    if (!document.getElementById('morada').value.trim())
        errar('morada', 'erro-morada', 'A morada é obrigatória.');
    if (!document.getElementById('codigo_postal').value.trim())
        errar('codigo_postal', 'erro-cp', 'O código postal é obrigatório.');
    if (!document.getElementById('nacionalidade').value.trim())
        errar('nacionalidade', 'erro-nac', 'A nacionalidade é obrigatória.');
    if (!document.getElementById('data_nascimento').value)
        errar('data_nascimento', 'erro-data', 'A data de nascimento é obrigatória.');
    if (!document.getElementById('id_curso').value)
        errar('id_curso', 'erro-curso', 'Seleciona o curso pretendido.');

    // Telefone — 9 dígitos
    const tel = document.getElementById('telefone').value.trim();
    if (!tel) {
        errar('telefone', 'erro-tel', 'O telefone é obrigatório.');
    } else if (!/^\d{9}$/.test(tel)) {
        errar('telefone', 'erro-tel', 'O telefone deve ter exatamente 9 dígitos.');
    }

    // Foto obrigatória ao submeter (só se ainda não tem foto)
    const action = e.submitter ? e.submitter.value : '';
    const foto = document.getElementById('foto');
    if (action === 'submeter' && foto.files.length === 0 && !temFoto) {
        errar('foto', 'erro-foto', 'A fotografia é obrigatória para submeter a ficha.');
    }

    // Validar extensão da foto se selecionada
    if (foto.files.length > 0) {
        const ext = foto.files[0].name.split('.').pop().toLowerCase();
        if (!['jpg','jpeg','png'].includes(ext)) {
            errar('foto', 'erro-foto', 'Apenas são aceites ficheiros JPG ou PNG.');
        }
        if (foto.files[0].size > 2 * 1024 * 1024) {
            errar('foto', 'erro-foto', 'A foto não pode ter mais de 2MB.');
        }
    }

    if (!valido) e.preventDefault();
});
</script>
</body>
</html>