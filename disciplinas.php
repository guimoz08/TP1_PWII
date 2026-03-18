<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";
$editar = null;

// Carregar disciplina para editar
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $res = $conn->query("SELECT * FROM disciplinas WHERE id_disc = $id");
    if ($res) $editar = $res->fetch_assoc();
}

// Guardar edição
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'editar') {
    $id_disc   = (int)$_POST['id_disc'];
    $nome_disc = trim($_POST['nome_disc'] ?? "");
    $id_curso  = (int)($_POST['id_curso'] ?? 0);
    $ano       = (int)($_POST['ano'] ?? 1);
    $semestre  = (int)($_POST['semestre'] ?? 1);
    if ($nome_disc && $id_curso > 0) {
        $stmt = $conn->prepare("UPDATE disciplinas SET nome_disc=?, id_curso=?, ano=?, semestre=? WHERE id_disc=?");
        $stmt->bind_param("siiii", $nome_disc, $id_curso, $ano, $semestre, $id_disc);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Disciplina atualizada com sucesso!</div>";
            $editar = null;
        } else {
            $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos.</div>";
    }
}

// Remover disciplina
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'remover') {
    $id_disc = (int)($_POST['id_disc'] ?? 0);
    if ($id_disc > 0) {
        $stmt = $conn->prepare("DELETE FROM disciplinas WHERE id_disc = ?");
        $stmt->bind_param("i", $id_disc);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Disciplina removida com sucesso!</div>";
        } else {
            $mensagem = "<div class='msg erro'>Erro ao remover: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Adicionar disciplina
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'adicionar') {
    $nome_disc = trim($_POST["nome_disc"] ?? "");
    $id_curso  = (int)($_POST["id_curso"] ?? 0);
    $ano       = (int)($_POST["ano"] ?? 1);
    $semestre  = (int)($_POST["semestre"] ?? 1);

    if ($nome_disc !== "" && $id_curso > 0) {
        // Verificar duplicação
        $chk = $conn->prepare("SELECT id_disc FROM disciplinas WHERE nome_disc = ? AND id_curso = ? AND ano = ? AND semestre = ?");
        $chk->bind_param("siii", $nome_disc, $id_curso, $ano, $semestre);
        $chk->execute(); $chk->store_result();
        if ($chk->num_rows > 0) {
            $mensagem = "<div class='msg erro'>⚠️ Já existe uma disciplina com esse nome neste curso/ano/semestre.</div>";
        } else {
            $stmt = $conn->prepare("INSERT INTO disciplinas (nome_disc, id_curso, ano, semestre) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("siii", $nome_disc, $id_curso, $ano, $semestre);
            if ($stmt->execute()) {
                $mensagem = "<div class='msg sucesso'>✅ Disciplina adicionada com sucesso!</div>";
            } else {
                $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
            }
            $stmt->close();
        }
        $chk->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos.</div>";
    }
}

// Carregar cursos
$cursos = [];
$res = $conn->query("SELECT id_curso, nome_curso FROM cursos ORDER BY nome_curso ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $cursos[] = $row;
    }
}

// Carregar disciplinas agrupadas por curso
$disciplinas_por_curso = [];
$res2 = $conn->query("
    SELECT d.id_disc, d.nome_disc, d.ano, d.semestre, c.id_curso, c.nome_curso
    FROM disciplinas d
    INNER JOIN cursos c ON c.id_curso = d.id_curso
    ORDER BY c.nome_curso ASC, d.ano ASC, d.semestre ASC, d.nome_disc ASC
");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        $disciplinas_por_curso[$row['id_curso']]['nome_curso'] = $row['nome_curso'];
        $disciplinas_por_curso[$row['id_curso']]['disciplinas'][] = [
            'id'       => $row['id_disc'],
            'nome'     => $row['nome_disc'],
            'ano'      => $row['ano'],
            'semestre' => $row['semestre'],
        ];
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerir Disciplinas</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #e8f5e9 0%, #e3f2fd 100%); min-height: 100vh; }

        header {
            background: #2e7d32;
            color: white;
            padding: 16px 40px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.2);
        }
        header h1 { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }

        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }

        h2 { color: #1b5e20; margin-bottom: 20px; font-size: 22px; }

        .card {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            width: 100%;
            max-width: 620px;
            margin-bottom: 25px;
        }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; }

        label { display: block; margin-bottom: 6px; font-weight: bold; font-size: 14px; color: #333; }
        input, select { width: 100%; padding: 11px 14px; margin-bottom: 15px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus, select:focus { outline: none; border-color: #4CAF50; }

        .btn-add { background: #4CAF50; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-add:hover { background: #45a049; }

        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 620px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }

        /* Blocos de curso */
        .curso-bloco { margin-bottom: 20px; }
        .curso-bloco:last-child { margin-bottom: 0; }
        .curso-header {
            font-size: 14px;
            font-weight: bold;
            color: #1976d2;
            padding: 8px 0;
            margin-bottom: 8px;
            border-bottom: 1px solid #e3f2fd;
        }

        /* Itens de disciplina */
        .disc-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 8px;
            border-bottom: 1px solid #f5f5f5;
        }
        .disc-item:last-child { border-bottom: none; }
        .disc-nome { font-size: 14px; color: #333; display: flex; align-items: center; gap: 8px; }

        .btn-remover {
            background: #ffebee;
            color: #c62828;
            border: 1px solid #ef9a9a;
            padding: 5px 12px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            transition: background 0.2s;
            white-space: nowrap;
        }
        .btn-remover:hover { background: #ef9a9a; color: white; }

        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }

        .empty { color: #bbb; font-size: 13px; font-style: italic; padding: 10px 0; }
    </style>
</head>
<body>

<header>
    <h1>📚 Gerir Disciplinas</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>

<div class="main">

    <h2>Gestão de Disciplinas</h2>

    <?php if ($mensagem): echo $mensagem; endif; ?>

    <!-- Formulário editar ou adicionar -->
    <?php if (count($cursos) === 0): ?>
        <div class="card">
            <p>Não há cursos registados. <a href="cursos.php">Cria primeiro um curso</a>.</p>
        </div>
    <?php elseif ($editar): ?>
        <div class="card">
            <div class="card-title" style="color:#e65100;border-bottom-color:#ffcc80;">✏️ Editar Disciplina</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="editar">
                <input type="hidden" name="id_disc" value="<?php echo $editar['id_disc']; ?>">
                <label>Curso:</label>
                <select name="id_curso" required>
                    <option value="">-- Seleciona um curso --</option>
                    <?php foreach ($cursos as $curso): ?>
                        <option value="<?php echo $curso['id_curso']; ?>" <?php echo $editar['id_curso'] == $curso['id_curso'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($curso['nome_curso']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label>Nome da Disciplina:</label>
                <input type="text" name="nome_disc" value="<?php echo htmlspecialchars($editar['nome_disc']); ?>" style="border-color:#e65100;" required>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label>Ano:</label>
                        <select name="ano" required>
                            <option value="1" <?php echo $editar['ano'] == 1 ? 'selected' : ''; ?>>1º Ano</option>
                            <option value="2" <?php echo $editar['ano'] == 2 ? 'selected' : ''; ?>>2º Ano</option>
                            <option value="3" <?php echo $editar['ano'] == 3 ? 'selected' : ''; ?>>3º Ano</option>
                        </select>
                    </div>
                    <div>
                        <label>Semestre:</label>
                        <select name="semestre" required>
                            <option value="1" <?php echo $editar['semestre'] == 1 ? 'selected' : ''; ?>>1º Semestre</option>
                            <option value="2" <?php echo $editar['semestre'] == 2 ? 'selected' : ''; ?>>2º Semestre</option>
                        </select>
                    </div>
                </div>
                <div style="margin-top:15px;">
                    <button type="submit" style="background:#e65100;color:white;padding:11px 22px;border:none;border-radius:6px;cursor:pointer;font-size:14px;font-weight:bold;margin-right:8px;">💾 Guardar Alterações</button>
                    <a href="disciplinas.php" style="background:#eee;color:#555;padding:11px 22px;border-radius:6px;text-decoration:none;font-size:14px;">✖ Cancelar</a>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="card">
            <div class="card-title">➕ Adicionar Nova Disciplina</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="adicionar">
                <label for="id_curso">Curso:</label>
                <select name="id_curso" id="id_curso" required>
                    <option value="">-- Seleciona um curso --</option>
                    <?php foreach ($cursos as $curso): ?>
                        <option value="<?php echo $curso['id_curso']; ?>"
                            <?php echo (isset($_POST['id_curso']) && $_POST['id_curso'] == $curso['id_curso']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($curso['nome_curso']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <label for="nome_disc">Nome da Disciplina:</label>
                <input type="text" name="nome_disc" id="nome_disc" placeholder="Ex: Matemática" required>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;">
                    <div>
                        <label for="ano">Ano:</label>
                        <select name="ano" id="ano" required>
                            <option value="1">1º Ano</option>
                            <option value="2">2º Ano</option>
                            <option value="3">3º Ano</option>
                        </select>
                    </div>
                    <div>
                        <label for="semestre">Semestre:</label>
                        <select name="semestre" id="semestre" required>
                            <option value="1">1º Semestre</option>
                            <option value="2">2º Semestre</option>
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn-add" style="margin-top:15px;">➕ Adicionar Disciplina</button>
            </form>
        </div>
    <?php endif; ?>

    <!-- Lista de disciplinas por curso -->
    <div class="card">
        <div class="card-title">📋 Disciplinas por Curso</div>
        <?php if (empty($disciplinas_por_curso)): ?>
            <p class="empty">Não há disciplinas registadas.</p>
        <?php else: ?>
            <?php foreach ($disciplinas_por_curso as $bloco): ?>
                <div class="curso-bloco">
                    <div class="curso-header">🎓 <?php echo htmlspecialchars($bloco['nome_curso']); ?></div>
                    <?php foreach ($bloco['disciplinas'] as $disc): ?>
                        <div class="disc-item">
                            <div class="disc-nome">
                                📖 <?php echo htmlspecialchars($disc['nome']); ?>
                                <span style="font-size:12px;color:#aaa;font-weight:normal;">— Ano <?php echo $disc['ano']; ?> · Sem. <?php echo $disc['semestre']; ?></span>
                            </div>
                            <div style="display:flex;gap:8px;">
                                <a href="disciplinas.php?editar=<?php echo $disc['id']; ?>" style="background:#fff8e1;color:#e65100;border:1px solid #ffcc80;padding:5px 12px;border-radius:6px;font-size:12px;text-decoration:none;">✏️ Editar</a>
                                <form method="POST" action="" onsubmit="return confirm('Tens a certeza que queres remover esta disciplina?');">
                                    <input type="hidden" name="action" value="remover">
                                    <input type="hidden" name="id_disc" value="<?php echo $disc['id']; ?>">
                                    <button type="submit" class="btn-remover">🗑 Remover</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Gestor</a>
        <a href="cursos.php">🎓 Gerir Cursos</a>
        <a href="plano_estudos.php">📋 Plano de Estudos</a>
    </div>

</div>
<script>
document.querySelectorAll("form").forEach(function(form) {
    form.addEventListener("submit", function(e) {
        let valido = true;
        form.querySelectorAll("input[required], select[required]").forEach(function(campo) {
            if (!campo.value.trim()) {
                campo.style.borderColor = "#c62828";
                valido = false;
            } else {
                campo.style.borderColor = "#2e7d32";
            }
        });
        if (!valido) {
            e.preventDefault();
            alert("Preenche todos os campos obrigatórios.");
        }
    });
    form.querySelectorAll("input, select").forEach(function(campo) {
        campo.addEventListener("input", function() {
            this.style.borderColor = this.value.trim() ? "#2e7d32" : "#ccc";
        });
    });
});
</script>
<script>
document.querySelectorAll("form").forEach(function(form) {
    form.addEventListener("submit", function(e) {
        const nome = form.querySelector("input[name=nome_disc]");
        const curso = form.querySelector("select[name=id_curso]");
        let valido = true;
        if (nome && nome.value.trim() === "") {
            nome.style.borderColor = "#c62828";
            valido = false;
        } else if (nome) { nome.style.borderColor = ""; }
        if (curso && curso.value === "") {
            curso.style.borderColor = "#c62828";
            valido = false;
        } else if (curso) { curso.style.borderColor = ""; }
        if (!valido) e.preventDefault();
    });
});
</script>
</body>
</html>