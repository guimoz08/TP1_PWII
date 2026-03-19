<?php
session_start();
require_once 'config.php';

$erro = "";

if (isset($_SESSION['login'])) {
    switch ($_SESSION['tipo']) {
        case 'gestor':      header("Location: gestor.php");      exit;
        case 'funcionario': header("Location: funcionario.php"); exit;
        case 'aluno':       header("Location: aluno.php");       exit;
        case 'candidato':   header("Location: candidato.php");   exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $login_input = trim($_POST["login"] ?? "");
    $pwd_input   = trim($_POST["pwd"] ?? "");

    if ($login_input === "" || $pwd_input === "") {
        $erro = "Preenche todos os campos.";
    } else {

        // 1. Verificar users (gestor / funcionario) — password_verify
        $stmt = $conn->prepare("SELECT login, tipo, pwd FROM users WHERE login = ?");
        $stmt->bind_param("s", $login_input);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            if (password_verify($pwd_input, $user['pwd'])) {
                $_SESSION['login'] = $user['login'];
                $_SESSION['tipo']  = $user['tipo'];
                $stmt->close(); $conn->close();
                header("Location: " . ($user['tipo'] === 'gestor' ? 'gestor.php' : 'funcionario.php'));
                exit;
            }
        }
        $stmt->close();

        // 2. Verificar alunos — buscar por login ou email pessoal, verificar password com password_verify
        $stmt2 = $conn->prepare("
            SELECT login, nome, pwd, conta_ativa, email_pessoal
            FROM alunos
            WHERE login = ? OR email_pessoal = ?
        ");
        $stmt2->bind_param("ss", $login_input, $login_input);
        $stmt2->execute();
        $res2 = $stmt2->get_result();

        if ($res2->num_rows === 1) {
            $aluno = $res2->fetch_assoc();

            // Verificar password com password_verify
            $pwd_ok = password_verify($pwd_input, $aluno['pwd']);

            if (!$pwd_ok) {
                $erro = "Login ou password incorretos.";
            } elseif ($aluno['conta_ativa'] == 1) {
                if ($login_input === $aluno['email_pessoal']) {
                    $erro = "A tua conta foi ativada. Usa o teu email institucional (@alunos.ipca.pt) para entrar no portal.";
                } else {
                    $_SESSION['login'] = $aluno['login'];
                    $_SESSION['nome']  = $aluno['nome'];
                    $_SESSION['tipo']  = 'aluno';
                    $stmt2->close(); $conn->close();
                    header("Location: aluno.php");
                    exit;
                }
            } else {
                $_SESSION['login'] = $aluno['login'];
                $_SESSION['nome']  = $aluno['nome'];
                $_SESSION['tipo']  = 'candidato';
                $stmt2->close(); $conn->close();
                header("Location: candidato.php");
                exit;
            }
        } else {
            $erro = "Login ou password incorretos.";
        }
        $stmt2->close();
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Login — IPCA</title>
    <style>
        :root {
            --green: #2e7d32;
            --green-strong: #1f6a2a;
            --blue-soft: #eef6ff;
            --green-soft: #eef8f0;
            --text: #1f2937;
            --muted: #6b7280;
        }
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: Arial, sans-serif;
            background:
                radial-gradient(circle at top left, rgba(76, 175, 80, 0.18), transparent 34%),
                radial-gradient(circle at bottom right, rgba(25, 118, 210, 0.16), transparent 30%),
                linear-gradient(135deg, #edf7ef 0%, #f4f9ff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }
        .container {
            background: rgba(255,255,255,0.95);
            padding: 38px;
            border-radius: 22px;
            border: 1px solid rgba(255,255,255,0.8);
            box-shadow: 0 24px 60px rgba(31, 71, 43, 0.16);
            width: 100%;
            max-width: 430px;
        }
        .logo {
            text-align: center;
            margin-bottom: 28px;
            padding: 18px 16px;
            border-radius: 18px;
            background: linear-gradient(135deg, var(--green-soft) 0%, var(--blue-soft) 100%);
            border: 1px solid #dbe8de;
        }
        .logo h1 { color: var(--green); font-size: 32px; }
        .logo p { color: var(--muted); font-size: 13px; margin-top: 6px; }
        .logo .subline { color: #4b5563; font-size: 12px; margin-top: 10px; }
        .logo .institution { display: inline-block; padding: 5px 10px; border-radius: 999px; background: rgba(46, 125, 50, 0.1); color: var(--green); font-size: 11px; font-weight: bold; letter-spacing: 0.6px; text-transform: uppercase; }
        label { display: block; font-weight: bold; margin-bottom: 7px; color: var(--text); font-size: 13px; }
        input {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #cfd8d3;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 14px;
            background: #fbfdfb;
            transition: border-color 0.2s, box-shadow 0.2s;
        }
        input:focus {
            outline: none;
            border-color: #4CAF50;
            box-shadow: 0 0 0 4px rgba(76, 175, 80, 0.12);
        }
        button {
            width: 100%;
            padding: 13px;
            background: linear-gradient(135deg, #43a047 0%, var(--green-strong) 100%);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            cursor: pointer;
            font-weight: bold;
            box-shadow: 0 12px 22px rgba(67, 160, 71, 0.22);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        button:hover { transform: translateY(-1px); box-shadow: 0 16px 28px rgba(67, 160, 71, 0.28); }
        .erro, .aviso { border-radius: 10px; padding: 11px 14px; margin-bottom: 16px; font-size: 14px; }
        .erro { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .aviso { background: #fff8e1; color: #e65100; border: 1px solid #ffcc80; }
        .registo-link { text-align: center; margin-top: 18px; font-size: 14px; color: var(--muted); }
        .registo-link a { color: #1976d2; text-decoration: none; font-weight: bold; }
        .registo-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">
            <h1>IPCA</h1>
            <p>Sistema de Gestão Académica</p>
            <div class="subline">Instituto Politécnico do Cávado e do Ave</div>
        </div>

        <?php if (isset($_GET['expirado'])): ?>
            <div class="aviso">⚠️ A tua sessão expirou. Faz login novamente.</div>
        <?php endif; ?>
        <?php if ($erro): ?>
            <div class="erro">⚠️ <?php echo htmlspecialchars($erro); ?></div>
        <?php endif; ?>

        <form method="POST" action="" autocomplete="off">
            <label for="login">Email ou utilizador:</label>
            <input type="text" name="login" id="login" placeholder="Email ou utilizador" autocomplete="username" required autofocus>
            <label for="pwd">Password:</label>
            <input type="password" name="pwd" id="pwd" placeholder="••••••••" autocomplete="current-password" required>
            <button type="submit">Entrar</button>
        </form>

        <div class="registo-link">
            Candidato? <a href="registo.php">Criar conta</a>
        </div>
    </div>
<script>
window.addEventListener('pageshow', function () {
    var login = document.getElementById('login');
    var pwd = document.getElementById('pwd');
    if (login) login.value = '';
    if (pwd) pwd.value = '';
});
</script>
</body>
</html>
