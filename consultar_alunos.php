<?php
$tipo_requerido = 'gestor';
require_once 'auth.php';
require_once 'config.php';

$alunos = [];
$res = $conn->query("
    SELECT a.login, a.nome, a.email, a.num_aluno, a.data_nascimento, a.telefone,
           c.nome_curso, f.foto
    FROM alunos a
    LEFT JOIN matriculas m ON m.login = a.login
    LEFT JOIN cursos c ON c.id_curso = m.id_curso
    LEFT JOIN fichas_aluno f ON (f.login = a.login OR f.login = a.email_pessoal)
    WHERE a.conta_ativa = 1
    ORDER BY a.nome ASC
");
if ($res) {
    while ($row = $res->fetch_assoc()) $alunos[] = $row;
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Consultar Alunos - IPCA</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: Arial, sans-serif; background: linear-gradient(135deg, #edf7ef 0%, #f4f9ff 100%); min-height: 100vh; }
        header { background: #2e7d32; color: white; padding: 16px 40px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 2px 8px rgba(0,0,0,0.2); }
        header h1 { font-size: 18px; }
        .header-right { display: flex; align-items: center; gap: 12px; }
        .user-badge { background: rgba(255,255,255,0.15); padding: 6px 14px; border-radius: 20px; font-size: 13px; }
        a.logout { background: rgba(255,255,255,0.2); color: white; padding: 7px 16px; border-radius: 20px; text-decoration: none; font-size: 13px; border: 1px solid rgba(255,255,255,0.3); }
        a.logout:hover { background: rgba(255,255,255,0.35); }
        .main { display: flex; flex-direction: column; align-items: center; padding: 40px 20px; }
        h2 { color: #1b5e20; margin-bottom: 20px; font-size: 22px; }
        .card { background: white; padding: 25px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.08); width: 100%; max-width: 1000px; margin-bottom: 25px; }
        .card-title { font-size: 16px; font-weight: bold; color: #2e7d32; margin-bottom: 18px; padding-bottom: 10px; border-bottom: 2px solid #c8e6c9; }
        .table-wrap { width: 100%; overflow-x: auto; border-radius: 10px; }
        table { border-collapse: collapse; width: 100%; min-width: 900px; }
        th { background: #4CAF50; color: white; padding: 11px 14px; text-align: left; font-size: 13px; white-space: nowrap; }
        td { padding: 11px 14px; border-bottom: 1px solid #f0f0f0; font-size: 13px; color: #333; vertical-align: middle; }
        tr:last-child td { border-bottom: none; }
        tr:hover td { background: #f1f8e9; }
        .col-foto { width: 72px; }
        .email-col { min-width: 220px; }
        .curso-col { min-width: 150px; }
        .empty { color: #aaa; text-align: center; padding: 24px; font-size: 14px; }
        .nav { display: flex; gap: 12px; margin-top: 10px; flex-wrap: wrap; justify-content: center; }
        .nav a { background: #1976d2; color: white; padding: 10px 18px; border-radius: 8px; text-decoration: none; font-size: 14px; }
        .nav a:hover { background: #1565c0; }
    </style>
</head>
<body>
<header>
    <h1>👥 Consultar Alunos</h1>
    <div class="header-right">
        <span class="user-badge">👤 <?php echo htmlspecialchars($_SESSION['login']); ?></span>
        <a href="logout.php" class="logout">⬅ Sair</a>
    </div>
</header>

<div class="main">
    <h2>Alunos Ativos</h2>

    <div class="card">
        <div class="card-title">📋 Lista de Alunos (<?php echo count($alunos); ?>)</div>
        <?php if (empty($alunos)): ?>
            <p class="empty">Não há alunos ativos registados.</p>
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
                                <td><?php echo htmlspecialchars($a['num_aluno'] ?? '—'); ?></td>
                                <td><strong><?php echo htmlspecialchars($a['nome']); ?></strong></td>
                                <td><?php echo htmlspecialchars($a['email'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($a['nome_curso'] ?? '—'); ?></td>
                                <td><?php echo htmlspecialchars($a['telefone'] ?? '—'); ?></td>
                                <td><?php echo $a['data_nascimento'] ? date('d/m/Y', strtotime($a['data_nascimento'])) : '—'; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <div class="nav">
        <a href="gestor.php">🏠 Painel Gestor</a>
        <a href="validar_fichas.php">📝 Validar Fichas</a>
    </div>
</div>
</body>
</html>
