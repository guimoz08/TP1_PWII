<?php
$tipo_requerido = 'aluno';
require_once 'auth.php';
require_once 'config.php';

$login = $_SESSION['login'];
$mensagem = "";

$stmt = $conn->prepare("
    SELECT a.id_aluno, a.login, a.nome, a.email, a.email_pessoal, a.telefone,
           f.id_ficha, f.morada, f.foto
    FROM alunos a
    LEFT JOIN fichas_aluno f ON (f.login = a.login OR f.login = a.email_pessoal)
    WHERE a.login = ?
    LIMIT 1
");
$stmt->bind_param("s", $login);
$stmt->execute();
$res = $stmt->get_result();
$aluno = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$aluno) {
    $conn->close();
    die("Aluno não encontrado.");
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST['action'] ?? '';

    if ($action === 'dados') {
        $telefone = trim($_POST['telefone'] ?? "");
        $morada   = trim($_POST['morada'] ?? "");
        $foto     = (!empty($aluno['foto']) && $aluno['foto'] !== '0') ? $aluno['foto'] : null;

        if ($telefone === "" || !preg_match('/^\d{9}$/', $telefone)) {
            $mensagem = "<div class='msg erro'>Indica um telefone com 9 dígitos.</div>";
        } else {
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
                $ext = strtolower(pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION));
                if (!in_array($ext, ['jpg', 'jpeg', 'png'])) {
                    $mensagem = "<div class='msg erro'>A foto tem de ser JPG ou PNG.</div>";
                } elseif ($_FILES['foto']['size'] > 2 * 1024 * 1024) {
                    $mensagem = "<div class='msg erro'>A foto não pode ter mais de 2MB.</div>";
                } else {
                    $dir_abs = str_replace('\\', '/', __DIR__) . '/uploads/fotos/';
                    if (!is_dir($dir_abs)) mkdir($dir_abs, 0755, true);
                    $nome_ficheiro = preg_replace('/[^a-zA-Z0-9_]/', '_', $login) . '_perfil_' . time() . '.' . $ext;
                    if (move_uploaded_file($_FILES['foto']['tmp_name'], $dir_abs . $nome_ficheiro)) {
                        $foto = 'uploads/fotos/' . $nome_ficheiro;
                    } else {
                        $mensagem = "<div class='msg erro'>Erro ao guardar a foto.</div>";
                    }
                }
            }

            if (!$mensagem) {
                $stmt = $conn->prepare("UPDATE alunos SET telefone=? WHERE login=?");
                $stmt->bind_param("ss", $telefone, $login);
                $okAluno = $stmt->execute();
                $stmt->close();

                if ($okAluno && $aluno['id_ficha']) {
                    $stmt = $conn->prepare("UPDATE fichas_aluno SET morada=?, foto=? WHERE id_ficha=?");
                    $stmt->bind_param("ssi", $morada, $foto, $aluno['id_ficha']);
                    $okFicha = $stmt->execute();
                    $stmt->close();
                } else {
                    $okFicha = $okAluno;
                }

                if ($okAluno && $okFicha) {
                    $mensagem = "<div class='msg sucesso'>Dados atualizados com sucesso!</div>";
                    $stmt = $conn->prepare("
                        SELECT a.id_aluno, a.login, a.nome, a.email, a.email_pessoal, a.telefone,
                               f.id_ficha, f.morada, f.foto
                        FROM alunos a
                        LEFT JOIN fichas_aluno f ON (f.login = a.login OR f.login = a.email_pessoal)
                        WHERE a.login = ?
                        LIMIT 1
                    ");
                    $stmt->bind_param("s", $login);
                    $stmt->execute();
                    $res = $stmt->get_result();
                    if ($res) $aluno = $res->fetch_assoc();
                    $stmt->close();
                } else {
                    $mensagem = "<div class='msg erro'>Não foi possível atualizar os dados.</div>";
                }
            }
        }
    }

    if ($action === 'password') {
        $pwd_atual   = trim($_POST['pwd_atual'] ?? "");
        $pwd_nova    = trim($_POST['pwd_nova'] ?? "");
        $pwd_confirm = trim($_POST['pwd_confirm'] ?? "");

        $stmt = $conn->prepare("SELECT pwd FROM alunos WHERE login=?");
        $stmt->bind_param("s", $login);
        $stmt->execute();
        $res = $stmt->get_result();
        $rowPwd = $res ? $res->fetch_assoc() : null;
        $stmt->close();

        if (!$rowPwd || !password_verify($pwd_atual, $rowPwd['pwd'])) {
            $mensagem = "<div class='msg erro'>A password atual está incorreta.</div>";
        } elseif (strlen($pwd_nova) < 4) {
            $mensagem = "<div class='msg erro'>A nova password deve ter pelo menos 4 caracteres.</div>";
        } elseif ($pwd_nova !== $pwd_confirm) {
            $mensagem = "<div class='msg erro'>A confirmação da password não coincide.</div>";
        } else {
            $pwd_hash = password_hash($pwd_nova, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE alunos SET pwd=? WHERE login=?");
            $stmt->bind_param("ss", $pwd_hash, $login);
            if ($stmt->execute()) {
                $mensagem = "<div class='msg sucesso'>Password alterada com sucesso!</div>";
            } else {
                $mensagem = "<div class='msg erro'>Não foi possível alterar a password.</div>";
            }
            $stmt->close();
        }
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Perfil do Aluno - IPCA</title>
    <style>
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
        header h1 { font-size: 18px; }
        .brand-title { display: flex; flex-direction: column; gap: 3px; }
        .brand-title small { font-size: 11px; text-transform: uppercase; letter-spacing: 0.8px; opacity: 0.82; }
        .brand-title strong { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }
        .hero { width: 100%; max-width: 760px; text-align: center; margin-bottom: 24px; padding: 26px 24px; border-radius: 22px; background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(237,243,255,0.98) 100%); border: 1px solid #dbe7f6; box-shadow: 0 18px 40px rgba(24, 73, 137, 0.1); }
        .hero .eyebrow { display: inline-block; margin-bottom: 10px; padding: 6px 12px; border-radius: 999px; background: rgba(21, 101, 192, 0.1); color: #0d47a1; font-size: 11px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.8px; }
        h2 { color: #0d47a1; margin-bottom: 8px; font-size: 28px; }
        .hero p { color: #5f6b7a; font-size: 14px; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 650px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .card { background: white; padding: 24px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 650px; margin-bottom: 24px; }
        .card-title { font-size: 16px; font-weight: bold; color: #1565c0; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #bbdefb; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-full { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 13px; color: #444; }
        input { width: 100%; padding: 10px 13px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus { outline: none; border-color: #1565c0; }
        .muted { background: #f5f5f5; color: #777; }
        .foto-atual { width: 84px; height: 84px; object-fit: cover; border-radius: 50%; border: 3px solid #1565c0; margin-bottom: 12px; display: block; }
        .btn { background: #1565c0; color: white; padding: 11px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn:hover { background: #0d47a1; }
        .nav { display: flex; gap: 12px; margin-top: 6px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
        @media (max-width: 700px) {
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header>
    <h1 class="brand-title"><small>Instituto Politécnico do Cávado e do Ave</small><strong>Perfil do Aluno</strong></h1>
    <div class="header-right">
        <span class="user-badge"><?php echo htmlspecialchars($aluno['nome'] ?? $login); ?></span>
        <a href="logout.php" class="logout">Sair</a>
    </div>
</header>
<div class="main">
    <div class="hero">
        <div class="eyebrow">Portal Académico</div>
        <h2>Os Meus Dados</h2>
        <p>Atualiza os teus contactos, fotografia e credenciais de acesso</p>
    </div>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <div class="card">
        <div class="card-title">Dados Pessoais</div>
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="action" value="dados">
            <?php if (!empty($aluno['foto']) && $aluno['foto'] !== '0'): ?>
                <img src="<?php echo htmlspecialchars($aluno['foto']); ?>" class="foto-atual" alt="Foto atual">
            <?php endif; ?>
            <div class="form-grid">
                <div>
                    <label>Nome</label>
                    <input type="text" value="<?php echo htmlspecialchars($aluno['nome'] ?? ''); ?>" class="muted" readonly>
                </div>
                <div>
                    <label>Email Institucional</label>
                    <input type="text" value="<?php echo htmlspecialchars($aluno['email'] ?? ''); ?>" class="muted" readonly>
                </div>
                <div>
                    <label>Telefone</label>
                    <input type="text" name="telefone" value="<?php echo htmlspecialchars($aluno['telefone'] ?? ''); ?>" placeholder="Ex: 912345678" required>
                </div>
                <div>
                    <label>Fotografia</label>
                    <input type="file" name="foto" accept=".jpg,.jpeg,.png">
                </div>
                <div class="form-full">
                    <label>Morada</label>
                    <input type="text" name="morada" value="<?php echo htmlspecialchars($aluno['morada'] ?? ''); ?>" placeholder="Ex: Rua das Flores, 123">
                </div>
            </div>
            <div style="margin-top:16px;">
                <button type="submit" class="btn">Guardar Dados</button>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="card-title">Alterar Password</div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="password">
            <div class="form-grid">
                <div class="form-full">
                    <label>Password Atual</label>
                    <input type="password" name="pwd_atual" required>
                </div>
                <div>
                    <label>Nova Password</label>
                    <input type="password" name="pwd_nova" required>
                </div>
                <div>
                    <label>Confirmar Nova Password</label>
                    <input type="password" name="pwd_confirm" required>
                </div>
            </div>
            <div style="margin-top:16px;">
                <button type="submit" class="btn">Alterar Password</button>
            </div>
        </form>
    </div>

    <div class="nav">
        <a href="aluno.php">Voltar ao Portal</a>
    </div>
</div>
</body>
</html>
