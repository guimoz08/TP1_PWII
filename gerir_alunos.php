<?php
$tipo_requerido = 'funcionario';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";
$editar = null;

// Carregar aluno para editar
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $res = $conn->query("SELECT * FROM alunos WHERE id_aluno = $id");
    if ($res) $editar = $res->fetch_assoc();
}

// Criar aluno
if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST['action'] === 'criar') {
    $login           = trim($_POST['login'] ?? "");
    $pwd             = trim($_POST['pwd'] ?? "");
    $nome            = trim($_POST['nome'] ?? "");
    $email           = trim($_POST['email'] ?? "");
    $num_aluno       = trim($_POST['num_aluno'] ?? "");
    $data_nascimento = trim($_POST['data_nascimento'] ?? "");
    $telefone        = trim($_POST['telefone'] ?? "");

    if ($login && $pwd && $nome && $email && $num_aluno && $data_nascimento && $telefone) {
        $pwd_hash = password_hash($pwd, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO alunos (login, pwd, nome, email, num_aluno, data_nascimento, telefone) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $login, $pwd_hash, $nome, $email, $num_aluno, $data_nascimento, $telefone);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Aluno criado! Login: <strong>$login</strong> | Password: <strong>$pwd</strong></div>";
        } else {
            $mensagem = $conn->errno === 1062
                ? "<div class='msg erro'>⚠️ Já existe um aluno com esse login ou número de aluno.</div>"
                : "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos.</div>";
    }
}

// Guardar edição
if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST['action'] === 'editar') {
    $id_aluno        = (int)$_POST['id_aluno'];
    $nome            = trim($_POST['nome'] ?? "");
    $email           = trim($_POST['email'] ?? "");
    $num_aluno       = trim($_POST['num_aluno'] ?? "");
    $data_nascimento = trim($_POST['data_nascimento'] ?? "");
    $telefone        = trim($_POST['telefone'] ?? "");
    $nova_pwd        = trim($_POST['pwd'] ?? "");

    if ($nome && $email && $num_aluno && $data_nascimento && $telefone) {
        if ($nova_pwd !== "") {
            $pwd_hash = password_hash($nova_pwd, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE alunos SET nome=?, email=?, num_aluno=?, data_nascimento=?, telefone=?, pwd=? WHERE id_aluno=?");
            $stmt->bind_param("ssssssi", $nome, $email, $num_aluno, $data_nascimento, $telefone, $pwd_hash, $id_aluno);
        } else {
            $stmt = $conn->prepare("UPDATE alunos SET nome=?, email=?, num_aluno=?, data_nascimento=?, telefone=? WHERE id_aluno=?");
            $stmt->bind_param("sssssi", $nome, $email, $num_aluno, $data_nascimento, $telefone, $id_aluno);
        }
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Dados atualizados com sucesso!</div>";
            $editar = null;
        } else {
            $mensagem = "<div class='msg erro'>Erro ao atualizar: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos.</div>";
    }
}

// Remover aluno
if ($_SERVER["REQUEST_METHOD"] === "POST" && $_POST['action'] === 'remover') {
    $id_aluno = (int)($_POST['id_aluno'] ?? 0);
    if ($id_aluno > 0) {
        $res = $conn->query("SELECT login FROM alunos WHERE id_aluno = $id_aluno");
        if ($res) {
            $row = $res->fetch_assoc();
            $conn->query("DELETE FROM matriculas WHERE login = '" . $row['login'] . "'");
        }
        $stmt = $conn->prepare("DELETE FROM alunos WHERE id_aluno = ?");
        $stmt->bind_param("i", $id_aluno);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Aluno removido com sucesso!</div>";
            $editar = null;
        } else {
            $mensagem = "<div class='msg erro'>Erro ao remover: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Carregar apenas alunos com conta ativa (matriculados)
$alunos = [];
$res = $conn->query("
    SELECT a.id_aluno, a.login, a.nome, a.email, a.num_aluno, a.data_nascimento, a.telefone,
           c.nome_curso, f.foto
    FROM alunos a
    LEFT JOIN matriculas m ON m.login = a.login
    LEFT JOIN cursos c ON c.id_curso = m.id_curso
    LEFT JOIN fichas_aluno f ON f.login = a.login OR f.login = a.email_pessoal
    WHERE a.conta_ativa = 1
    ORDER BY a.nome ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $alunos[] = $row;
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerir Alunos</title>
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

        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 780px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #bbdefb; color: #1565c0; }
        .card-title.edit { color: #e65100; border-bottom-color: #ffcc80; }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 13px; color: #444; }
        input { width: 100%; padding: 10px 13px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus { outline: none; border-color: #1976d2; }
        input.edit:focus { border-color: #e65100; }

        .btn-row { display: flex; gap: 10px; margin-top: 16px; align-items: center; flex-wrap: wrap; }
        .btn-add  { background: #1976d2; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-add:hover { background: #1565c0; }
        .btn-save { background: #e65100; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-save:hover { background: #bf360c; }
        .btn-cancel { background: #eee; color: #555; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; text-decoration: none; }
        .btn-cancel:hover { background: #ddd; }

        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 780px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }

        .table-wrap { width: 100%; overflow-x: auto; border-radius: 10px; }
        table { border-collapse: collapse; width: 100%; min-width: 940px; }
        th { background: #1976d2; color: white; padding: 11px 14px; text-align: left; font-size: 13px; white-space: nowrap; }
        td { padding: 11px 14px; border-bottom: 1px solid #f0f0f0; font-size: 13px; color: #333; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f1f8e9; }

        .col-foto { width: 72px; }
        .col-acoes { width: 180px; text-align: right; }
        .email-col { min-width: 210px; }
        .curso-col { min-width: 120px; }
        .acoes { display: flex; gap: 8px; justify-content: flex-end; align-items: center; flex-wrap: nowrap; }
        .acoes form { margin: 0; }
        .btn-editar  { background: #fff8e1; color: #e65100; border: 1px solid #ffcc80; padding: 5px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; white-space: nowrap; }
        .btn-editar:hover { background: #ffcc80; }
        .btn-remover { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; padding: 5px 12px; border-radius: 6px; cursor: pointer; font-size: 12px; white-space: nowrap; }
        .btn-remover:hover { background: #ef9a9a; color: white; }

        @media (max-width: 980px) {
            .card { max-width: 100%; }
            .main { padding: 30px 14px; }
        }

        .empty { color: #bbb; font-size: 13px; font-style: italic; padding: 20px 0; text-align: center; }
        .hint  { font-size: 12px; color: #aaa; margin-top: -10px; margin-bottom: 12px; }

        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>

<header>
    <h1>👥 Gerir Alunos</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>

<div class="main">
    <h2>Gestão de Alunos</h2>

    <?php if ($mensagem): echo $mensagem; endif; ?>

    <!-- Formulário editar -->
    <?php if ($editar): ?>
    <div class="card">
        <div class="card-title edit">✏️ Editar — <?php echo htmlspecialchars($editar['nome']); ?></div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="editar">
            <input type="hidden" name="id_aluno" value="<?php echo $editar['id_aluno']; ?>">
            <div class="form-grid">
                <div>
                    <label>Nome Completo:</label>
                    <input type="text" name="nome" value="<?php echo htmlspecialchars($editar['nome']); ?>" class="edit" required>
                </div>
                <div>
                    <label>Nº de Aluno:</label>
                    <input type="text" name="num_aluno" value="<?php echo htmlspecialchars($editar['num_aluno']); ?>" class="edit" required>
                </div>
                <div>
                    <label>Email:</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($editar['email']); ?>" class="edit" required>
                </div>
                <div>
                    <label>Telefone:</label>
                    <input type="text" name="telefone" value="<?php echo htmlspecialchars($editar['telefone']); ?>" class="edit" required>
                </div>
                <div>
                    <label>Data de Nascimento:</label>
                    <input type="date" name="data_nascimento" value="<?php echo $editar['data_nascimento']; ?>" class="edit" required>
                </div>
                <div>
                    <label>Nova Password <span style="color:#aaa;font-weight:normal;">(deixa vazio para manter)</span></label>
                    <input type="text" name="pwd" placeholder="Nova password..." class="edit">
                </div>
            </div>
            <div class="btn-row">
                <button type="submit" class="btn-save">💾 Guardar Alterações</button>
                <a href="gerir_alunos.php" class="btn-cancel">✖ Cancelar</a>
            </div>
        </form>
    </div>
    <?php else: ?>
    <!-- Informação -->
    <div class="card" style="background:#e3f2fd;border-left:4px solid #1976d2;">
        <p style="font-size:14px;color:#1565c0;">ℹ️ Aqui podes consultar, editar ou remover alunos já matriculados. Os registos iniciais continuam a ser feitos pelo portal de candidatura.</p>
    </div>
    <?php endif; ?>

    <!-- Tabela de alunos -->
    <div class="card">
        <div class="card-title">📋 Alunos Registados (<?php echo count($alunos); ?>)</div>
        <?php if (empty($alunos)): ?>
            <p class="empty">Não há alunos registados.</p>
        <?php else: ?>
            <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th class="col-foto">Foto</th>
                        <th>Nº Aluno</th>
                        <th>Nome</th>
                        <th class="email-col">Email Institucional</th>
                        <th class="curso-col">Curso</th>
                        <th>Telefone</th>
                        <th>Nascimento</th>
                        <th class="col-acoes">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alunos as $a): ?>
                        <tr>
                            <td class="col-foto">
                                <?php if ($a['foto'] && $a['foto'] !== '0'): ?>
                                    <img src="<?php echo htmlspecialchars($a['foto']); ?>" style="width:40px;height:40px;object-fit:cover;border-radius:50%;border:2px solid #4CAF50;">
                                <?php else: ?>
                                    <span style="font-size:24px;">👤</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo htmlspecialchars($a['num_aluno']); ?></td>
                            <td><strong><?php echo htmlspecialchars($a['nome']); ?></strong></td>
                            <td><?php echo htmlspecialchars($a['email']); ?></td>
                            <td><?php echo htmlspecialchars($a['nome_curso'] ?? '—'); ?></td>
                            <td><?php echo htmlspecialchars($a['telefone']); ?></td>
                            <td><?php echo $a['data_nascimento'] ? date('d/m/Y', strtotime($a['data_nascimento'])) : '—'; ?></td>
                            <td class="col-acoes">
                                <div class="acoes">
                                    <a href="gerir_alunos.php?editar=<?php echo $a['id_aluno']; ?>" class="btn-editar">✏️ Editar</a>
                                    <form method="POST" action="" onsubmit="return confirm('Tens a certeza? As matrículas deste aluno também serão removidas.');">
                                        <input type="hidden" name="action" value="remover">
                                        <input type="hidden" name="id_aluno" value="<?php echo $a['id_aluno']; ?>">
                                        <button type="submit" class="btn-remover">🗑 Remover</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="funcionario.php">🏠 Painel Funcionário</a>
        <a href="gerir_pedidos.php">📋 Pedidos de Matrícula</a>
    </div>
</div>
<script>
// Validar formulário de edição
const formEditar = document.querySelector('form[action=""] input[name="action"][value="editar"]');
if (formEditar) {
    formEditar.closest('form').addEventListener('submit', function(e) {
        let valido = true;
        this.querySelectorAll('input[required]').forEach(function(input) {
            if (input.value.trim() === '') {
                input.style.borderColor = '#c62828';
                valido = false;
            } else {
                input.style.borderColor = '#2e7d32';
            }
        });
        if (!valido) {
            e.preventDefault();
            alert('Preenche todos os campos obrigatórios.');
        }
    });
}
// Feedback em tempo real
document.querySelectorAll('input[required]').forEach(function(input) {
    input.addEventListener('input', function() {
        this.style.borderColor = this.value.trim() ? '#2e7d32' : '#c62828';
    });
});
</script>
