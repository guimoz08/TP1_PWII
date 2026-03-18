<?php
session_start();
require_once 'config.php';

$erro = "";
$sucesso = "";

if (isset($_SESSION['login'])) {
    header("Location: candidato.php"); exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nome          = trim($_POST['nome'] ?? "");
    $email_pessoal = trim($_POST['email_pessoal'] ?? "");
    $pwd           = trim($_POST['pwd'] ?? "");
    $pwd_confirm   = trim($_POST['pwd_confirm'] ?? "");

    if (!$nome || !$email_pessoal || !$pwd || !$pwd_confirm) {
        $erro = "Preenche todos os campos.";
    } elseif (!filter_var($email_pessoal, FILTER_VALIDATE_EMAIL)) {
        $erro = "Email inválido.";
    } elseif (strlen($pwd) < 6) {
        $erro = "A password deve ter pelo menos 6 caracteres.";
    } elseif ($pwd !== $pwd_confirm) {
        $erro = "As passwords não coincidem.";
    } else {
        // Verificar se email já existe
        $stmt = $conn->prepare("SELECT id_aluno FROM alunos WHERE email_pessoal = ? OR login = ?");
        $stmt->bind_param("ss", $email_pessoal, $email_pessoal);
        $stmt->execute();
        $stmt->store_result();
        if ($stmt->num_rows > 0) {
            $stmt->close();
            $erro = "Já existe uma conta com este email.";
        } else {
            $stmt->close();
            $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);
            $stmt2 = $conn->prepare("INSERT INTO alunos (login, pwd, pwd_temp, nome, email_pessoal, conta_ativa) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt2->bind_param("sssss", $email_pessoal, $pwd_hash, $pwd_hash, $nome, $email_pessoal);
            if ($stmt2->execute()) {
                $_SESSION['login'] = $email_pessoal;
                $_SESSION['nome']  = $nome;
                $_SESSION['tipo']  = 'candidato';
                $stmt2->close(); $conn->close();
                header("Location: candidato.php");
                exit;
            } else {
                $erro = "Erro ao criar conta: " . $conn->error;
            }
            $stmt2->close();
        }
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Criar Conta — IPCA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e8f5e9 0%, #e3f2fd 100%); min-height: 100vh; display: flex; align-items: center; justify-content: center; }
        .container { background: white; padding: 40px; border-radius: 14px; box-shadow: 0 6px 20px rgba(0,0,0,0.12); width: 100%; max-width: 400px; }
        .logo { text-align: center; margin-bottom: 25px; }
        .logo h1 { color: #2e7d32; font-size: 26px; }
        .logo p { color: #777; font-size: 13px; margin-top: 4px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; color: #333; font-size: 14px; }
        input { width: 100%; padding: 11px 14px; border: 1px solid #ccc; border-radius: 6px; margin-bottom: 14px; font-size: 14px; }
        input:focus { outline: none; border-color: #4CAF50; }
        button { width: 100%; padding: 12px; background: #4CAF50; color: white; border: none; border-radius: 6px; font-size: 15px; cursor: pointer; font-weight: bold; margin-top: 4px; }
        button:hover { background: #45a049; }
        .erro { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; border-radius: 6px; padding: 10px 14px; margin-bottom: 16px; font-size: 14px; }
        .hint { font-size: 12px; color: #aaa; margin-top: -10px; margin-bottom: 14px; }
        .login-link { text-align: center; margin-top: 18px; font-size: 14px; color: #666; }
        .login-link a { color: #1976d2; text-decoration: none; font-weight: bold; }
        .login-link a:hover { text-decoration: underline; }
        .info-box { background: #e3f2fd; border-left: 4px solid #1976d2; padding: 12px 14px; border-radius: 6px; margin-bottom: 20px; font-size: 13px; color: #1565c0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>🎓 IPCA</h1>
            <p>Criar conta de candidato</p>
        </div>

        <div class="info-box">
            ℹ️ Esta conta é <strong>temporária</strong>. Após aprovação da matrícula receberás as credenciais institucionais.
        </div>

        <?php if ($erro): ?>
            <div class="erro">⚠️ <?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <label>Nome Completo:</label>
            <input type="text" name="nome" placeholder="Ex: João Silva" value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>" required>

            <label>Email Pessoal:</label>
            <input type="email" name="email_pessoal" placeholder="Ex: joao@gmail.com" value="<?php echo htmlspecialchars($_POST['email_pessoal'] ?? ''); ?>" required>

            <label>Password:</label>
            <input type="password" name="pwd" placeholder="Mínimo 6 caracteres" required>
            <p class="hint">Mínimo 6 caracteres</p>

            <label>Confirmar Password:</label>
            <input type="password" name="pwd_confirm" placeholder="Repete a password" required>

            <button type="submit">Criar Conta</button>
        </form>

        <div class="login-link">
            Já tens conta? <a href="login.php">Fazer login</a>
        </div>
    </div>
</body>
</html>