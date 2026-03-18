<?php
$tipo_requerido = 'funcionario';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    $id_pedido    = (int)$_POST['id_pedido'];
    $action       = $_POST['action'];
    $observacoes  = trim($_POST['observacoes'] ?? "");
    $decidido_por = $_SESSION['login'];
    $estado       = $action === 'aprovar' ? 'aprovado' : 'rejeitado';

    $res = $conn->query("SELECT p.*, a.nome FROM pedidos_matricula p INNER JOIN alunos a ON a.login = p.login WHERE p.id_pedido = $id_pedido");
    $pedido = $res ? $res->fetch_assoc() : null;

    if (!$pedido) {
        $mensagem = "<div class='msg erro'>Pedido não encontrado.</div>";
    } elseif ($action === 'rejeitar') {
        $stmt = $conn->prepare("UPDATE pedidos_matricula SET estado='rejeitado', observacoes=?, decidido_por=?, data_decisao=NOW() WHERE id_pedido=?");
        $stmt->bind_param("ssi", $observacoes, $decidido_por, $id_pedido);
        $stmt->execute(); $stmt->close();
        $mensagem = "<div class='msg sucesso'>✅ Pedido rejeitado com registo.</div>";
    } elseif ($action === 'aprovar') {
        $login_antigo = $pedido['login'];
        $id_curso     = (int)$pedido['id_curso'];

        // Gerar número de aluno sequencial
        $res2 = $conn->query("SELECT num_aluno FROM alunos WHERE num_aluno != '' AND num_aluno IS NOT NULL AND num_aluno LIKE 'a%' ORDER BY num_aluno DESC LIMIT 1");
        $ultimo = $res2 ? $res2->fetch_assoc() : null;
        $proximo = 1;
        if ($ultimo && preg_match('/a(\d+)/', $ultimo['num_aluno'], $m)) {
            $proximo = (int)$m[1] + 1;
        }
        $num_aluno = 'a' . str_pad($proximo, 5, '0', STR_PAD_LEFT);

        // Gerar email escolar
        $partes      = explode(' ', trim($pedido['nome']));
        $primeiro    = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', $partes[0]));
        $ultimo_nome = strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', end($partes)));
        $email_base  = $primeiro . '.' . $ultimo_nome;
        $email_escolar = $email_base . '@alunos.ipca.pt';

        // Garantir unicidade
        $contador = 1;
        while (true) {
            $chk = $conn->prepare("SELECT id_aluno FROM alunos WHERE login = ?");
            $chk->bind_param("s", $email_escolar);
            $chk->execute(); $chk->store_result();
            if ($chk->num_rows === 0) { $chk->close(); break; }
            $chk->close();
            $email_escolar = $email_base . $contador . '@alunos.ipca.pt';
            $contador++;
        }

        $pwd_inicial = $num_aluno;
        $pwd_hash    = password_hash($pwd_inicial, PASSWORD_DEFAULT);

        // Atualizar aluno com dados institucionais
        $stmt = $conn->prepare("UPDATE alunos SET login=?, pwd=?, num_aluno=?, email=?, conta_ativa=1 WHERE login=?");
        $stmt->bind_param("sssss", $email_escolar, $pwd_hash, $num_aluno, $email_escolar, $login_antigo);
        $stmt->execute(); $stmt->close();

        // Aprovar pedido
        $conn->query("UPDATE pedidos_matricula SET estado='aprovado', observacoes='".addslashes($observacoes)."', decidido_por='$decidido_por', data_decisao=NOW() WHERE id_pedido=$id_pedido");

        // Matricular
        $conn->query("DELETE FROM matriculas WHERE login = '$email_escolar'");
        $ins = $conn->prepare("INSERT INTO matriculas (login, id_curso) VALUES (?, ?)");
        $ins->bind_param("si", $email_escolar, $id_curso);
        $ins->execute(); $ins->close();

        $_SESSION['credenciais_geradas'] = [
            'nome'          => $pedido['nome'],
            'email_escolar' => $email_escolar,
            'num_aluno'     => $num_aluno,
            'pwd_inicial'   => $pwd_inicial,
        ];

        $mensagem = "<div class='msg sucesso'>✅ Pedido aprovado! Credenciais geradas.</div>";
    }
}

$credenciais = null;
if (isset($_SESSION['credenciais_geradas'])) {
    $credenciais = $_SESSION['credenciais_geradas'];
    unset($_SESSION['credenciais_geradas']);
}

$pedidos = [];
$res = $conn->query("
    SELECT p.*, a.nome, a.email_pessoal, c.nome_curso, f.foto
    FROM pedidos_matricula p
    LEFT JOIN alunos a ON (a.login = p.login OR a.email_pessoal = p.login)
    INNER JOIN cursos c ON c.id_curso = p.id_curso
    LEFT JOIN fichas_aluno f ON (f.login = p.login OR f.login = a.email_pessoal OR f.login = a.login)
    ORDER BY FIELD(p.estado,'pendente','rejeitado','aprovado'), p.created_at DESC
");
if ($res) while ($row = $res->fetch_assoc()) $pedidos[] = $row;

$conn->close();

$estado_label = [
    'pendente'  => ['texto' => 'Pendente',  'cor' => '#e65100'],
    'aprovado'  => ['texto' => 'Aprovado',  'cor' => '#2e7d32'],
    'rejeitado' => ['texto' => 'Rejeitado', 'cor' => '#c62828'],
];
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Pedidos de Matrícula — IPCA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e3f2fd 0%, #ede7f6 100%); min-height: 100vh; }
        header { background: #1565c0; color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        header h1 { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }
        h2 { color: #0d47a1; margin-bottom: 20px; font-size: 22px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 800px; margin-bottom: 20px; }
        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #eee; flex-wrap: wrap; gap: 10px; }
        .aluno-info h3 { font-size: 16px; color: #222; margin-bottom: 4px; }
        .aluno-info p { font-size: 13px; color: #888; }
        .estado-badge { display: inline-block; padding: 4px 14px; border-radius: 12px; font-size: 12px; font-weight: bold; color: white; }
        .curso-tag { background: #e3f2fd; color: #1565c0; padding: 6px 14px; border-radius: 8px; font-size: 14px; font-weight: bold; display: inline-block; margin-bottom: 10px; }
        .data-pedido { font-size: 12px; color: #aaa; margin-bottom: 10px; }
        .form-decisao { display: flex; gap: 10px; align-items: flex-end; flex-wrap: wrap; }
        .form-decisao textarea { flex: 1; min-width: 200px; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 13px; resize: vertical; min-height: 60px; }
        .form-decisao textarea:focus { outline: none; border-color: #1976d2; }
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
        .credenciais-box { background: #e8f5e9; border: 2px solid #4CAF50; border-radius: 12px; padding: 22px 25px; width: 100%; max-width: 800px; margin-bottom: 25px; }
        .credenciais-box h3 { color: #2e7d32; margin-bottom: 16px; font-size: 16px; }
        .cred-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 14px; }
        .cred-item { background: white; border-radius: 8px; padding: 12px 16px; }
        .cred-item label { font-size: 11px; color: #888; text-transform: uppercase; letter-spacing: 0.5px; display: block; margin-bottom: 4px; font-weight: bold; }
        .cred-item span { font-size: 16px; font-weight: bold; color: #1b5e20; }
        .cred-aviso { font-size: 13px; color: #555; background: #fff8e1; padding: 10px 14px; border-radius: 6px; border-left: 4px solid #f9a825; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>
<header>
    <h1>📋 Pedidos de Matrícula</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Gestão de Pedidos de Matrícula</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if ($credenciais): ?>
    <div class="credenciais-box">
        <h3>🔑 Credenciais Geradas — <?php echo htmlspecialchars($credenciais['nome']); ?></h3>
        <div class="cred-grid">
            <div class="cred-item">
                <label>Nº de Aluno</label>
                <span><?php echo htmlspecialchars($credenciais['num_aluno']); ?></span>
            </div>
            <div class="cred-item">
                <label>Email Institucional</label>
                <span><?php echo htmlspecialchars($credenciais['email_escolar']); ?></span>
            </div>
            <div class="cred-item">
                <label>Password Inicial</label>
                <span><?php echo htmlspecialchars($credenciais['pwd_inicial']); ?></span>
            </div>
        </div>
        <p class="cred-aviso">⚠️ Entrega estas credenciais ao aluno presencialmente. A password inicial é o número de aluno.</p>
    </div>
    <?php endif; ?>

    <?php if (empty($pedidos)): ?>
        <div class="card"><p class="empty">Não há pedidos de matrícula.</p></div>
    <?php else: ?>
        <?php foreach ($pedidos as $p): ?>
        <div class="card">
            <div class="card-header">
                <div class="aluno-info">
                    <h3>👤 <?php echo htmlspecialchars($p['nome']); ?></h3>
                    <p>Email pessoal: <?php echo htmlspecialchars($p['email_pessoal'] ?? $p['login']); ?></p>
                </div>
                <span class="estado-badge" style="background:<?php echo $estado_label[$p['estado']]['cor']; ?>">
                    <?php echo $estado_label[$p['estado']]['texto']; ?>
                </span>
            </div>
            <?php if ($p['foto']): ?>
                <img src="<?php echo htmlspecialchars($p['foto']); ?>" style="width:60px;height:60px;object-fit:cover;border-radius:50%;border:3px solid #1976d2;margin-bottom:12px;display:block;" alt="Foto">
            <?php endif; ?>
            <div class="curso-tag">🎓 <?php echo htmlspecialchars($p['nome_curso']); ?></div>
            <div class="data-pedido">Submetido em <?php echo date('d/m/Y H:i', strtotime($p['created_at'])); ?></div>

            <?php if ($p['observacoes'] && $p['estado'] !== 'pendente'): ?>
                <div class="obs-box">💬 <strong>Observações:</strong> <?php echo htmlspecialchars($p['observacoes']); ?></div>
            <?php endif; ?>

            <?php if ($p['estado'] === 'pendente'): ?>
            <form method="POST" action="">
                <input type="hidden" name="id_pedido" value="<?php echo $p['id_pedido']; ?>">
                <div class="form-decisao">
                    <textarea name="observacoes" placeholder="Observações / justificação (opcional)..."></textarea>
                    <button type="submit" name="action" value="aprovar" class="btn-aprovar">✅ Aprovar</button>
                    <button type="submit" name="action" value="rejeitar" class="btn-rejeitar" onclick="return confirm('Tens a certeza?')">❌ Rejeitar</button>
                </div>
            </form>
            <?php elseif ($p['decidido_por']): ?>
                <p class="auditoria">🔍 Decidido por <strong><?php echo htmlspecialchars($p['decidido_por']); ?></strong> em <?php echo date('d/m/Y H:i', strtotime($p['data_decisao'])); ?></p>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="nav">
        <a href="funcionario.php">🏠 Painel Funcionário</a>
        <a href="pautas.php">📊 Pautas</a>
    </div>
</div>
</body>
</html>
