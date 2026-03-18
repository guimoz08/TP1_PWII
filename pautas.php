<?php
$tipo_requerido = 'funcionario';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";

// Criar pauta
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'criar') {
    $id_disc    = (int)$_POST['id_disc'];
    $ano_letivo = trim($_POST['ano_letivo'] ?? "");
    $epoca      = trim($_POST['epoca'] ?? "");
    $criado_por = $_SESSION['login'];

    if ($id_disc && $ano_letivo && $epoca) {
        $stmt = $conn->prepare("INSERT INTO pautas (id_disc, ano_letivo, epoca, criado_por) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isss", $id_disc, $ano_letivo, $epoca, $criado_por);
        if ($stmt->execute()) {
            $id_pauta = $conn->insert_id;
            // Inserir alunos elegíveis (matriculados no curso dessa disciplina)
            $conn->query("
                INSERT INTO notas (id_pauta, login)
                SELECT $id_pauta, m.login
                FROM matriculas m
                INNER JOIN disciplinas d ON d.id_curso = m.id_curso
                WHERE d.id_disc = $id_disc
            ");
            $mensagem = "<div class='msg sucesso'>✅ Pauta criada com sucesso!</div>";
        } else {
            $mensagem = $conn->errno === 1062
                ? "<div class='msg erro'>⚠️ Já existe uma pauta para esta disciplina, ano letivo e época.</div>"
                : "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Preenche todos os campos.</div>";
    }
}

// Guardar notas
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'notas') {
    $id_pauta = (int)$_POST['id_pauta'];
    $notas    = $_POST['notas'] ?? [];
    foreach ($notas as $id_nota => $nota) {
        $nota_val = $nota === '' ? null : (float)$nota;
        if ($nota_val !== null && ($nota_val < 0 || $nota_val > 20)) continue;
        $stmt = $conn->prepare("UPDATE notas SET nota=? WHERE id_nota=? AND id_pauta=?");
        $stmt->bind_param("dii", $nota_val, $id_nota, $id_pauta);
        $stmt->execute();
        $stmt->close();
    }
    $mensagem = "<div class='msg sucesso'>✅ Notas guardadas com sucesso!</div>";
}

// Editar pauta
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'editar') {
    $id_pauta   = (int)$_POST['id_pauta'];
    $ano_letivo = trim($_POST['ano_letivo'] ?? "");
    $epoca      = trim($_POST['epoca'] ?? "");
    if ($id_pauta && $ano_letivo && $epoca) {
        $stmt = $conn->prepare("UPDATE pautas SET ano_letivo=?, epoca=? WHERE id_pauta=?");
        $stmt->bind_param("ssi", $ano_letivo, $epoca, $id_pauta);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Pauta atualizada com sucesso!</div>";
        } else {
            $mensagem = $conn->errno === 1062
                ? "<div class='msg erro'>⚠️ Já existe uma pauta com esta disciplina, ano letivo e época.</div>"
                : "<div class='msg erro'>Erro: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Remover pauta
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'remover') {
    $id_pauta = (int)$_POST['id_pauta'];
    if ($id_pauta) {
        $conn->query("DELETE FROM notas WHERE id_pauta = $id_pauta");
        $stmt = $conn->prepare("DELETE FROM pautas WHERE id_pauta = ?");
        $stmt->bind_param("i", $id_pauta);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Pauta removida com sucesso!</div>";
        } else {
            $mensagem = "<div class='msg erro'>Erro ao remover: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Carregar disciplinas agrupadas por curso/ano/semestre
$disciplinas = [];
$res = $conn->query("
    SELECT d.id_disc, d.nome_disc, d.ano, d.semestre, c.nome_curso 
    FROM disciplinas d 
    INNER JOIN cursos c ON c.id_curso = d.id_curso 
    ORDER BY c.nome_curso, d.ano, d.semestre, d.nome_disc
");
if ($res) while ($row = $res->fetch_assoc()) $disciplinas[] = $row;

// Filtro por disciplina
$filtro_disc = (int)($_GET['disc'] ?? 0);

// Carregar pautas
$pautas = [];
$sql_pautas = "
    SELECT p.*, d.nome_disc, d.ano, d.semestre, c.nome_curso
    FROM pautas p
    INNER JOIN disciplinas d ON d.id_disc = p.id_disc
    INNER JOIN cursos c ON c.id_curso = d.id_curso
";
if ($filtro_disc > 0) $sql_pautas .= " WHERE p.id_disc = $filtro_disc";
$sql_pautas .= " ORDER BY d.nome_disc, p.ano_letivo DESC, p.epoca";
$res = $conn->query($sql_pautas);
if ($res) while ($row = $res->fetch_assoc()) $pautas[] = $row;

// Editar pauta — carregar dados
$editar_pauta = null;
if (isset($_GET['editar'])) {
    $id = (int)$_GET['editar'];
    $res = $conn->query("SELECT p.*, d.nome_disc FROM pautas p INNER JOIN disciplinas d ON d.id_disc = p.id_disc WHERE p.id_pauta = $id");
    if ($res) $editar_pauta = $res->fetch_assoc();
}

// Ver notas de pauta específica
$pauta_detalhe = null;
$notas_pauta   = [];
if (isset($_GET['pauta'])) {
    $id = (int)$_GET['pauta'];
    $res = $conn->query("SELECT p.*, d.nome_disc, c.nome_curso FROM pautas p INNER JOIN disciplinas d ON d.id_disc = p.id_disc INNER JOIN cursos c ON c.id_curso = d.id_curso WHERE p.id_pauta = $id");
    if ($res) $pauta_detalhe = $res->fetch_assoc();
    $res = $conn->query("SELECT n.id_nota, n.nota, a.nome, a.num_aluno FROM notas n INNER JOIN alunos a ON a.login = n.login WHERE n.id_pauta = $id ORDER BY a.nome");
    if ($res) while ($row = $res->fetch_assoc()) $notas_pauta[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Pautas — IPCA</title>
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
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 750px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; color: #1565c0; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #bbdefb; }
        .form-row { display: flex; gap: 14px; flex-wrap: wrap; align-items: flex-end; }
        .form-group { flex: 1; min-width: 150px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; font-size: 13px; color: #444; }
        input, select { width: 100%; padding: 10px 13px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        input:focus, select:focus { outline: none; border-color: #1976d2; }
        .btn-criar { background: #1976d2; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-criar:hover { background: #1565c0; }
        .btn-guardar { background: #2e7d32; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; }
        .btn-guardar:hover { background: #1b5e20; }
        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 750px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro    { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }
        table { border-collapse: collapse; width: 100%; }
        th { background: #1976d2; color: white; padding: 11px 14px; text-align: left; font-size: 13px; }
        td { padding: 11px 14px; border-bottom: 1px solid #f0f0f0; font-size: 13px; color: #333; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f0f4ff; }
        .nota-input { width: 70px; padding: 6px 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; text-align: center; }
        .nota-input:focus { outline: none; border-color: #1976d2; }
        .btn-ver { background: #e3f2fd; color: #1565c0; border: 1px solid #bbdefb; padding: 5px 12px; border-radius: 6px; font-size: 12px; text-decoration: none; white-space: nowrap; }
        .btn-ver:hover { background: #bbdefb; }
        .empty { color: #aaa; text-align: center; padding: 20px; font-size: 14px; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
        .pauta-header { background: #e3f2fd; padding: 14px 18px; border-radius: 8px; margin-bottom: 18px; }
        .pauta-header h3 { color: #1565c0; font-size: 16px; margin-bottom: 4px; }
        .pauta-header p { color: #555; font-size: 13px; }
    </style>
</head>
<body>
<header>
    <h1>📊 Pautas de Avaliação</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>
<div class="main">
    <h2>Pautas de Avaliação</h2>
    <?php if ($mensagem): echo $mensagem; endif; ?>

    <?php if ($pauta_detalhe): ?>
    <!-- Lançar notas -->
    <div class="card">
        <div class="card-title">📝 Lançar Notas</div>
        <div class="pauta-header">
            <h3>📚 <?php echo htmlspecialchars($pauta_detalhe['nome_disc']); ?> — <?php echo htmlspecialchars($pauta_detalhe['nome_curso']); ?></h3>
            <p>Ano letivo: <?php echo htmlspecialchars($pauta_detalhe['ano_letivo']); ?> · Época: <?php echo htmlspecialchars($pauta_detalhe['epoca']); ?></p>
        </div>
        <?php if (empty($notas_pauta)): ?>
            <p class="empty">Não há alunos matriculados neste curso.</p>
        <?php else: ?>
        <form method="POST" action="pautas.php">
            <input type="hidden" name="action" value="notas">
            <input type="hidden" name="id_pauta" value="<?php echo $pauta_detalhe['id_pauta']; ?>">
            <table>
                <thead><tr><th>Nº Aluno</th><th>Nome</th><th>Nota (0-20)</th></tr></thead>
                <tbody>
                <?php foreach ($notas_pauta as $n): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($n['num_aluno']); ?></td>
                        <td><?php echo htmlspecialchars($n['nome']); ?></td>
                        <td><input type="number" name="notas[<?php echo $n['id_nota']; ?>]" value="<?php echo $n['nota'] !== null ? $n['nota'] : ''; ?>" min="0" max="20" step="0.1" class="nota-input"></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
            <div style="margin-top:16px;">
                <button type="submit" class="btn-guardar">💾 Guardar Notas</button>
            </div>
        </form>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Criar pauta -->
    <div class="card">
        <div class="card-title">➕ Criar Nova Pauta</div>
        <?php if (empty($disciplinas)): ?>
            <p class="empty">Não há disciplinas registadas.</p>
        <?php else: ?>
        <form method="POST" action="pautas.php">
            <input type="hidden" name="action" value="criar">
            <div class="form-row">
                <div class="form-group">
                    <label>Disciplina:</label>
                    <select name="id_disc" required>
                        <option value="">-- Seleciona --</option>
                        <?php 
                        $curso_atual = '';
                        $ano_atual = '';
                        $sem_atual = '';
                        foreach ($disciplinas as $d):
                            if ($d['nome_curso'] !== $curso_atual) {
                                if ($curso_atual !== '') echo '</optgroup>';
                                $curso_atual = $d['nome_curso'];
                                $ano_atual = '';
                                $sem_atual = '';
                                echo '<optgroup label="🎓 ' . htmlspecialchars($d['nome_curso']) . '">';
                            }
                            $label_sem = $d['ano'] . 'º Ano · ' . $d['semestre'] . 'º Semestre';
                            if ($label_sem !== $ano_atual . $sem_atual) {
                                $ano_atual = $d['ano'];
                                $sem_atual = $d['semestre'];
                            }
                        ?>
                            <option value="<?php echo $d['id_disc']; ?>">
                                <?php echo htmlspecialchars($d['nome_disc']); ?> (<?php echo $d['ano']; ?>ºAno · <?php echo $d['semestre']; ?>ºSem)
                            </option>
                        <?php endforeach; if ($curso_atual !== '') echo '</optgroup>'; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Ano Letivo:</label>
                    <input type="text" name="ano_letivo" placeholder="Ex: 2025/2026" required>
                </div>
                <div class="form-group">
                    <label>Época:</label>
                    <select name="epoca" required>
                        <option value="Normal">Normal</option>
                        <option value="Recurso">Recurso</option>
                        <option value="Especial">Especial</option>
                    </select>
                </div>
                <button type="submit" class="btn-criar">➕ Criar</button>
            </div>
        </form>
        <?php endif; ?>
    </div>

    <!-- Formulário de edição -->
    <?php if ($editar_pauta): ?>
    <div class="card">
        <div class="card-title" style="color:#e65100;border-bottom-color:#ffcc80;">✏️ Editar Pauta — <?php echo htmlspecialchars($editar_pauta['nome_disc']); ?></div>
        <form method="POST" action="pautas.php">
            <input type="hidden" name="action" value="editar">
            <input type="hidden" name="id_pauta" value="<?php echo $editar_pauta['id_pauta']; ?>">
            <div class="form-row">
                <div class="form-group">
                    <label>Ano Letivo:</label>
                    <input type="text" name="ano_letivo" value="<?php echo htmlspecialchars($editar_pauta['ano_letivo']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Época:</label>
                    <select name="epoca" required>
                        <option value="Normal" <?php echo $editar_pauta['epoca'] === 'Normal' ? 'selected' : ''; ?>>Normal</option>
                        <option value="Recurso" <?php echo $editar_pauta['epoca'] === 'Recurso' ? 'selected' : ''; ?>>Recurso</option>
                        <option value="Especial" <?php echo $editar_pauta['epoca'] === 'Especial' ? 'selected' : ''; ?>>Especial</option>
                    </select>
                </div>
                <button type="submit" class="btn-criar" style="background:#e65100;">💾 Guardar</button>
                <a href="pautas.php" style="background:#eee;color:#555;padding:11px 16px;border-radius:6px;text-decoration:none;font-size:14px;align-self:flex-end;">✖ Cancelar</a>
            </div>
        </form>
    </div>
    <?php endif; ?>

    <!-- Lista de pautas -->
    <div class="card">
        <div class="card-title">📋 Pautas Existentes</div>
        <!-- Filtro por disciplina -->
        <form method="GET" action="pautas.php" style="margin-bottom:16px;display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap;">
            <div style="flex:1;min-width:200px;">
                <label style="font-size:13px;font-weight:bold;color:#444;display:block;margin-bottom:5px;">Filtrar por disciplina:</label>
                <select name="disc" style="width:100%;padding:9px 12px;border:1px solid #ccc;border-radius:6px;font-size:14px;">
                    <option value="0">-- Todas as disciplinas --</option>
                    <?php
                    $curso_atual = '';
                    foreach ($disciplinas as $d):
                        if ($d['nome_curso'] !== $curso_atual) {
                            if ($curso_atual !== '') echo '</optgroup>';
                            $curso_atual = $d['nome_curso'];
                            echo '<optgroup label="🎓 ' . htmlspecialchars($d['nome_curso']) . '">';
                        }
                    ?>
                        <option value="<?php echo $d['id_disc']; ?>" <?php echo $filtro_disc == $d['id_disc'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($d['nome_disc']); ?> (<?php echo $d['ano']; ?>ºAno · <?php echo $d['semestre']; ?>ºSem)
                        </option>
                    <?php endforeach; if ($curso_atual !== '') echo '</optgroup>'; ?>
                </select>
            </div>
            <button type="submit" style="background:#1976d2;color:white;padding:9px 18px;border:none;border-radius:6px;cursor:pointer;font-size:14px;font-weight:bold;">🔍 Filtrar</button>
            <?php if ($filtro_disc > 0): ?>
                <a href="pautas.php" style="background:#eee;color:#555;padding:9px 18px;border-radius:6px;text-decoration:none;font-size:14px;">✖ Limpar</a>
            <?php endif; ?>
        </form>
        <?php if (empty($pautas)): ?>
            <p class="empty">Não há pautas criadas.</p>
        <?php else: ?>
        <table>
            <thead><tr><th>Disciplina</th><th>Ano/Sem</th><th>Curso</th><th>Ano Letivo</th><th>Época</th><th>Criado por</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($pautas as $p): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['nome_disc']); ?></td>
                    <td style="white-space:nowrap;"><?php echo $p['ano']; ?>º Ano · <?php echo $p['semestre']; ?>º Sem</td>
                    <td><?php echo htmlspecialchars($p['nome_curso']); ?></td>
                    <td><?php echo htmlspecialchars($p['ano_letivo']); ?></td>
                    <td><?php echo htmlspecialchars($p['epoca']); ?></td>
                    <td><?php echo htmlspecialchars($p['criado_por']); ?></td>
                    <td>
                        <div style="display:flex;gap:6px;flex-wrap:wrap;">
                            <a href="pautas.php?pauta=<?php echo $p['id_pauta']; ?>" class="btn-ver">📝 Notas</a>
                            <a href="pautas.php?editar=<?php echo $p['id_pauta']; ?>" style="background:#fff8e1;color:#e65100;border:1px solid #ffcc80;padding:5px 10px;border-radius:6px;font-size:12px;text-decoration:none;">✏️ Editar</a>
                            <form method="POST" action="pautas.php" onsubmit="return confirm('Tens a certeza? As notas desta pauta também serão removidas.');" style="margin:0;">
                                <input type="hidden" name="action" value="remover">
                                <input type="hidden" name="id_pauta" value="<?php echo $p['id_pauta']; ?>">
                                <button type="submit" style="background:#ffebee;color:#c62828;border:1px solid #ef9a9a;padding:5px 10px;border-radius:6px;font-size:12px;cursor:pointer;">🗑 Remover</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="funcionario.php">🏠 Painel Funcionário</a>
        <a href="pedidos_matricula.php">📋 Pedidos de Matrícula</a>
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
</body>
</html>