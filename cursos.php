<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";
$editar = null;

// Carregar curso para editar
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $res = $conn->query("SELECT * FROM cursos WHERE id_curso = $id");
    if ($res) $editar = $res->fetch_assoc();
}

// Guardar edição
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'editar') {
    $id_curso   = (int)$_POST['id_curso'];
    $nome_curso = trim($_POST['nome_curso'] ?? "");
    if ($nome_curso && $id_curso > 0) {
        $stmt = $conn->prepare("UPDATE cursos SET nome_curso=? WHERE id_curso=?");
        $stmt->bind_param("si", $nome_curso, $id_curso);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Curso atualizado com sucesso!</div>";
            $editar = null;
        } else {
            $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche o nome do curso.</div>";
    }
}

// Remover curso
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'remover') {
    $id_curso = (int)($_POST['id_curso'] ?? 0);
    if ($id_curso > 0) {
        $res = $conn->query("SELECT COUNT(*) as total FROM disciplinas WHERE id_curso = $id_curso");
        $row = $res->fetch_assoc();
        if ($row['total'] > 0) {
            $mensagem = "<div class='msg erro'>⚠️ Não é possível remover: este curso tem {$row['total']} disciplina(s) associada(s). Remove primeiro as disciplinas.</div>";
        } else {
            $stmt = $conn->prepare("DELETE FROM cursos WHERE id_curso = ?");
            $stmt->bind_param("i", $id_curso);
            if ($stmt->execute()) {
                $mensagem = "<div class='msg sucesso'>✅ Curso removido com sucesso!</div>";
            } else {
                $mensagem = "<div class='msg erro'>Erro ao remover: " . $conn->error . "</div>";
            }
            $stmt->close();
        }
    }
}

// Adicionar curso
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'adicionar') {
    $nome_curso = trim($_POST["nome_curso"] ?? "");
    if ($nome_curso !== "") {
        $stmt = $conn->prepare("INSERT INTO cursos (nome_curso) VALUES (?)");
        $stmt->bind_param("s", $nome_curso);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Curso criado com sucesso!</div>";
        } else {
            $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche o nome do curso.</div>";
    }
}

$cursos = [];
$res = $conn->query("SELECT id_curso, nome_curso FROM cursos ORDER BY nome_curso ASC");
if ($res) while ($row = $res->fetch_assoc()) $cursos[] = $row;

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerir Cursos — IPCA</title>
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
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 600px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; }
        .card-title.edit { color: #e65100; border-bottom-color: #ffcc80; }
        label { display: block; margin-bottom: 6px; font-weight: bold; font-size: 14px; color: #333; }
        input { width: 100%; padding: 11px 14px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus { outline: none; border-color: #4CAF50; }
        input.edit:focus { border-color: #e65100; }
        .btn-add  { background: #4CAF50; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-add:hover { background: #45a049; }
        .btn-save { background: #e65100; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; margin-right: 8px; }
        .btn-save:hover { background: #bf360c; }
        .btn-cancel { background: #eee; color: #555; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; text-decoration: none; display: inline-block; }
        .btn-cancel:hover { background: #ddd; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 600px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        .curso-item { display: flex; align-items: center; justify-content: space-between; padding: 12px 10px; border-bottom: 1px solid #f0f0f0; }
        .curso-item:last-child { border-bottom: none; }
        .curso-nome { font-size: 15px; color: #222; }
        .acoes { display: flex; gap: 8px; }
        .btn-editar { background: #fff8e1; color: #e65100; border: 1px solid #ffcc80; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; text-decoration: none; }
        .btn-editar:hover { background: #ffcc80; }
        .btn-remover { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; padding: 6px 14px; border-radius: 6px; cursor: pointer; font-size: 13px; }
        .btn-remover:hover { background: #ef9a9a; color: white; }
        .count { font-size: 13px; color: #888; margin-bottom: 14px; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>
<header>
    <h1>🎓 Gerir Cursos</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Gestão de Cursos</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if ($editar): ?>
    <!-- Formulário editar -->
    <div class="card">
        <div class="card-title edit">✏️ Editar Curso</div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="editar">
            <input type="hidden" name="id_curso" value="<?php echo $editar['id_curso']; ?>">
            <label>Nome do Curso:</label>
            <input type="text" name="nome_curso" value="<?php echo htmlspecialchars($editar['nome_curso']); ?>" class="edit" required>
            <button type="submit" class="btn-save">💾 Guardar Alterações</button>
            <a href="cursos.php" class="btn-cancel">✖ Cancelar</a>
        </form>
    </div>
    <?php else: ?>
    <!-- Formulário adicionar -->
    <div class="card">
        <div class="card-title">➕ Adicionar Novo Curso</div>
        <form method="POST" action="">
            <input type="hidden" name="action" value="adicionar">
            <label>Nome do Curso:</label>
            <input type="text" name="nome_curso" placeholder="Ex: Engenharia Informática" required>
            <button type="submit" class="btn-add">➕ Criar Curso</button>
        </form>
    </div>
    <?php endif; ?>

    <!-- Lista de cursos -->
    <div class="card">
        <div class="card-title">📋 Cursos Existentes</div>
        <?php if (empty($cursos)): ?>
            <p style="color:#aaa; text-align:center; padding: 20px 0;">Não há cursos registados.</p>
        <?php else: ?>
            <p class="count"><?php echo count($cursos); ?> curso(s) registado(s)</p>
            <?php foreach ($cursos as $curso): ?>
                <div class="curso-item">
                    <div class="curso-nome">🎓 <?php echo htmlspecialchars($curso['nome_curso']); ?></div>
                    <div class="acoes">
                        <a href="cursos.php?editar=<?php echo $curso['id_curso']; ?>" class="btn-editar">✏️ Editar</a>
                        <form method="POST" action="" onsubmit="return confirm('Tens a certeza que queres remover este curso?');">
                            <input type="hidden" name="action" value="remover">
                            <input type="hidden" name="id_curso" value="<?php echo $curso['id_curso']; ?>">
                            <button type="submit" class="btn-remover">🗑 Remover</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Gestor</a>
        <a href="disciplinas.php">📚 Gerir Disciplinas</a>
        <a href="plano_estudos.php">📋 Plano de Estudos</a>
    </div>
</div>
<script>
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        const input = form.querySelector('input[name="nome_curso"]');
        if (input && input.value.trim() === '') {
            input.style.borderColor = '#c62828';
            input.focus();
            e.preventDefault();
            let span = form.querySelector('.erro-js');
            if (!span) {
                span = document.createElement('span');
                span.className = 'erro-js';
                span.style.cssText = 'color:#c62828;font-size:12px;display:block;margin-top:-10px;margin-bottom:8px;';
                input.parentNode.insertBefore(span, input.nextSibling);
            }
            span.textContent = 'Preenche o nome do curso.';
        } else if (input) {
            input.style.borderColor = '';
        }
    });
});
</script>
<script>
document.querySelectorAll('form').forEach(function(form) {
    form.addEventListener('submit', function(e) {
        const action = form.querySelector('[name="action"]');
        if (action && action.value === 'remover') return;
        const input = form.querySelector('[name="nome_curso"]');
        if (input && input.value.trim().length < 3) {
            input.style.borderColor = '#c62828';
            alert('O nome do curso deve ter pelo menos 3 caracteres.');
            e.preventDefault();
        } else if (input) {
            input.style.borderColor = '#4CAF50';
        }
    });
});
</script>