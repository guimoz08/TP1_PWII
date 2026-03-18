<?php
mysqli_report(MYSQLI_REPORT_OFF);
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$mensagem = "";

// Inscrever aluno
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'inscrever') {
    $login    = trim($_POST['login'] ?? "");
    $id_curso = (int)($_POST['id_curso'] ?? 0);

    if ($login !== "" && $id_curso > 0) {
        $stmt = $conn->prepare("INSERT INTO matriculas (login, id_curso) VALUES (?, ?)");
        $stmt->bind_param("si", $login, $id_curso);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Aluno inscrito com sucesso!</div>";
        } else {
            if ($conn->errno === 1062) {
                $mensagem = "<div class='msg erro'>⚠️ Este aluno já está inscrito num curso. Remove a matrícula atual primeiro.</div>";
            } else {
                $mensagem = "<div class='msg erro'>Erro: " . $conn->error . "</div>";
            }
        }
        $stmt->close();
    } else {
        $mensagem = "<div class='msg erro'>Seleciona um aluno e um curso.</div>";
    }
}

// Remover matrícula
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === 'remover') {
    $id_matricula = (int)($_POST['id_matricula'] ?? 0);
    if ($id_matricula > 0) {
        $stmt = $conn->prepare("DELETE FROM matriculas WHERE id_matricula = ?");
        $stmt->bind_param("i", $id_matricula);
        if ($stmt->execute()) {
            $mensagem = "<div class='msg sucesso'>✅ Matrícula removida com sucesso!</div>";
        } else {
            $mensagem = "<div class='msg erro'>Erro ao remover: " . $conn->error . "</div>";
        }
        $stmt->close();
    }
}

// Carregar alunos da tabela alunos
$alunos = [];
$res = $conn->query("SELECT login, nome FROM alunos ORDER BY nome ASC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $alunos[] = ['login' => $row['login'], 'nome' => $row['nome']];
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

// Carregar matrículas agrupadas por aluno
$matriculas = [];
$res = $conn->query("
    SELECT m.id_matricula, m.login, a.nome, c.nome_curso
    FROM matriculas m
    INNER JOIN alunos a ON a.login = m.login
    INNER JOIN cursos c ON c.id_curso = m.id_curso
    ORDER BY a.nome ASC, c.nome_curso ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $matriculas[$row['login']]['nome'] = $row['nome'];
        $matriculas[$row['login']]['matriculas'][] = [
            'id'    => $row['id_matricula'],
            'curso' => $row['nome_curso']
        ];
    }
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerir Matrículas</title>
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
            max-width: 650px;
            margin-bottom: 25px;
        }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; }

        .form-row { display: flex; gap: 15px; align-items: flex-end; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 160px; }
        label { display: block; margin-bottom: 6px; font-weight: bold; font-size: 14px; color: #333; }
        select { width: 100%; padding: 11px 14px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; }
        select:focus { outline: none; border-color: #4CAF50; }

        .btn-add { background: #4CAF50; color: white; padding: 11px 22px; border: none; border-radius: 6px; cursor: pointer; font-size: 14px; font-weight: bold; white-space: nowrap; }
        .btn-add:hover { background: #45a049; }

        .msg { padding: 12px 16px; border-radius: 6px; margin-bottom: 20px; font-size: 14px; width: 100%; max-width: 650px; }
        .sucesso { background: #e8f5e9; color: #2e7d32; border: 1px solid #a5d6a7; }
        .erro { background: #ffebee; color: #c62828; border: 1px solid #ef9a9a; }

        .aluno-bloco { margin-bottom: 20px; }
        .aluno-bloco:last-child { margin-bottom: 0; }
        .aluno-header {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 15px;
            font-weight: bold;
            color: #1976d2;
            padding: 8px 0;
            margin-bottom: 8px;
            border-bottom: 1px solid #e3f2fd;
        }
        .aluno-login { font-size: 12px; color: #999; font-weight: normal; }

        .matricula-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 10px 8px;
            border-bottom: 1px solid #f5f5f5;
        }
        .matricula-item:last-child { border-bottom: none; }
        .matricula-nome { font-size: 14px; color: #333; display: flex; align-items: center; gap: 8px; }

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

        .empty { color: #bbb; font-size: 13px; font-style: italic; padding: 15px 0; text-align: center; }
        .sem-matriculas { color: #bbb; font-size: 13px; font-style: italic; padding: 6px 8px; }

        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>

<header>
    <h1>📝 Gerir Matrículas</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>

<div class="main">

    <h2>Gestão de Matrículas</h2>

    <?php if ($mensagem): echo $mensagem; endif; ?>

    <!-- Formulário inscrever -->
    <div class="card">
        <div class="card-title">➕ Inscrever Aluno num Curso</div>
        <?php if (empty($alunos)): ?>
            <p class="empty">Não há alunos registados. <a href="gerir_alunos.php">Cria primeiro um aluno</a>.</p>
        <?php elseif (empty($cursos)): ?>
            <p class="empty">Não há cursos registados. <a href="cursos.php">Cria primeiro um curso</a>.</p>
        <?php else: ?>
            <form method="POST" action="">
                <input type="hidden" name="action" value="inscrever">
                <div class="form-row">
                    <div class="form-group">
                        <label>Aluno:</label>
                        <select name="login" required>
                            <option value="">-- Seleciona aluno --</option>
                            <?php foreach ($alunos as $aluno): ?>
                                <option value="<?php echo htmlspecialchars($aluno['login']); ?>">
                                    👤 <?php echo htmlspecialchars($aluno['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Curso:</label>
                        <select name="id_curso" required>
                            <option value="">-- Seleciona curso --</option>
                            <?php foreach ($cursos as $curso): ?>
                                <option value="<?php echo $curso['id_curso']; ?>">
                                    🎓 <?php echo htmlspecialchars($curso['nome_curso']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-add">➕ Inscrever</button>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <!-- Lista de matrículas -->
    <div class="card">
        <div class="card-title">📋 Matrículas Atuais</div>
        <?php if (empty($alunos)): ?>
            <p class="empty">Não há alunos registados.</p>
        <?php else: ?>
            <?php foreach ($alunos as $aluno): ?>
                <div class="aluno-bloco">
                    <div class="aluno-header">
                        👤 <?php echo htmlspecialchars($aluno['nome']); ?>
                        <span class="aluno-login">(<?php echo htmlspecialchars($aluno['login']); ?>)</span>
                    </div>
                    <?php if (!isset($matriculas[$aluno['login']])): ?>
                        <div class="sem-matriculas">Sem matrículas</div>
                    <?php else: ?>
                        <?php foreach ($matriculas[$aluno['login']]['matriculas'] as $m): ?>
                            <div class="matricula-item">
                                <div class="matricula-nome">🎓 <?php echo htmlspecialchars($m['curso']); ?></div>
                                <form method="POST" action="" onsubmit="return confirm('Tens a certeza que queres remover esta matrícula?');">
                                    <input type="hidden" name="action" value="remover">
                                    <input type="hidden" name="id_matricula" value="<?php echo $m['id']; ?>">
                                    <button type="submit" class="btn-remover">🗑 Remover</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Admin</a>
        <a href="gerir_alunos.php">👥 Gerir Alunos</a>
        <a href="cursos.php">🎓 Gerir Cursos</a>
        <a href="plano_estudos.php">📋 Plano de Estudos</a>
    </div>

</div>
</body>
</html>