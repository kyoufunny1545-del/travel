<?php
// SQLiteデータベースへの接続・テーブル自動作成
$dbFile = __DIR__ . '/travels.sqlite';
$pdo = new PDO("sqlite:" . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$pdo->exec("CREATE TABLE IF NOT EXISTS travels (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    name TEXT NOT NULL,
    location TEXT NOT NULL,
    spots TEXT NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// POSTリクエストの処理（追加・更新・削除）
$statusMessage = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = $_POST['edit_id'] ?? '';
        $name = trim($_POST['name'] ?? '');
        $location = trim($_POST['location'] ?? '');
        $spotsArray = array_filter(array_map('trim', $_POST['spots'] ?? []), fn($v) => $v !== '');
        $spots = implode('、', $spotsArray);

        if ($name && $location && $spots) {
            if ($id) {
                // 更新処理
                $stmt = $pdo->prepare("UPDATE travels SET name = ?, location = ?, spots = ? WHERE id = ?");
                $stmt->execute([$name, $location, $spots, $id]);
                $statusMessage = "更新が完了しました！";
            } else {
                // 新規登録処理
                $stmt = $pdo->prepare("INSERT INTO travels (name, location, spots) VALUES (?, ?, ?)");
                $stmt->execute([$name, $location, $spots]);
                $statusMessage = "送信が完了しました！";
            }
        }
    } elseif ($action === 'delete') {
        // 削除処理
        $id = $_POST['delete_id'] ?? '';
        if ($id) {
            $stmt = $pdo->prepare("DELETE FROM travels WHERE id = ?");
            $stmt->execute([$id]);
            $statusMessage = "削除しました";
        }
    }
}

// 編集用データの取得（編集ボタンが押された場合）
$editData = null;
if (isset($_GET['edit_id'])) {
    $stmt = $pdo->prepare("SELECT * FROM travels WHERE id = ?");
    $stmt->execute([$_GET['edit_id']]);
    $editData = $stmt->fetch(PDO::FETCH_ASSOC);
}

// 一覧データの取得（送信日時の降順）
$stmt = $pdo->query("SELECT * FROM travels ORDER BY created_at DESC");
$travels = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>行きたい場所集約（PHP版）</title>
  <style>
    body { font-family: sans-serif; max-width: 900px; margin: 30px auto; padding: 0 20px; }
    form { background-color: #f5f5f5; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
    .form-group { margin-bottom: 15px; }
    label { display: block; margin-bottom: 5px; font-weight: bold; }
    input[type="text"] { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
    .spot-group { display: flex; gap: 10px; margin-bottom: 8px; }
    .spot-group input { flex: 1; }
    button, a.btn-cancel-link { border: none; padding: 10px 15px; border-radius: 4px; cursor: pointer; color: white; text-decoration: none; display: inline-block; text-align: center; box-sizing: border-box; }
    .btn-submit { background-color: <?= $editData ? '#28a745' : '#007bff' ?>; width: 100%; font-size: 16px; margin-top: 10px; }
    .btn-add { background-color: #17a2b8; margin-bottom: 10px; }
    .btn-remove { background-color: #6c757d; }
    table { width: 100%; border-collapse: collapse; margin-top: 15px; }
    th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
    th { background-color: #f2f2f2; }
    .status { margin-top: 10px; font-weight: bold; color: green; text-align: center; }

    .action-btns { display: flex; gap: 5px; }
    .btn-edit { background-color: #ffc107; color: #333; padding: 5px 10px; text-decoration: none; border-radius: 4px; font-size: 13px; }
    .btn-delete { background-color: #dc3545; padding: 5px 10px; font-size: 13px; }
    .btn-cancel-link { background-color: #6c757d; margin-top: 5px; width: 100%; }
  </style>
</head>
<body>

  <h1><?= $editData ? '登録データの編集' : '行きたい場所の登録（PHP集約）' ?></h1>

  <form method="POST" action="index.php">
    <input type="hidden" name="action" value="save">
    <input type="hidden" name="edit_id" value="<?= htmlspecialchars($editData['id'] ?? '') ?>">

    <div class="form-group">
      <label for="name">名前：</label>
      <input type="text" id="name" name="name" placeholder="例：山田太郎" value="<?= htmlspecialchars($editData['name'] ?? '') ?>" required>
    </div>

    <div class="form-group">
      <label for="location">行きたい場所（県）：</label>
      <input type="text" id="location" name="location" placeholder="例：北海道" value="<?= htmlspecialchars($editData['location'] ?? '') ?>" required>
    </div>

    <div class="form-group">
      <label>観光地：</label>
      <div id="spotsContainer">
        <?php
        $editSpots = isset($editData['spots']) ? explode('、', $editData['spots']) : [''];
        foreach ($editSpots as $index => $spot):
        ?>
          <div class="spot-group">
            <input type="text" name="spots[]" class="spot-input" placeholder="例：函館山" value="<?= htmlspecialchars($spot) ?>" required>
            <?php if ($index > 0): ?>
              <button type="button" class="btn-remove" onclick="this.parentElement.remove()">削除</button>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
      <button type="button" id="addSpotBtn" class="btn-add">＋ 観光地を追加</button>
    </div>

    <button type="submit" class="btn-submit"><?= $editData ? '変更を保存する' : '送信して登録' ?></button>
    <?php if ($editData): ?>
      <a href="index.php" class="btn-cancel-link">編集をキャンセル</a>
    <?php endif; ?>

    <?php if ($statusMessage): ?>
      <div class="status"><?= htmlspecialchars($statusMessage) ?></div>
    <?php endif; ?>
  </form>

  <h2>集約データ一覧</h2>
  <table>
    <thead>
      <tr>
        <th>名前</th>
        <th>行きたい場所（県）</th>
        <th>観光地</th>
        <th>送信日時</th>
        <th>操作</th>
      </tr>
    </thead>
    <tbody>
      <?php if (empty($travels)): ?>
        <tr><td colspan="5" style="text-align:center;">まだデータがありません</td></tr>
      <?php else: ?>
        <?php foreach ($travels as $row): ?>
          <tr>
            <td><?= htmlspecialchars($row['name']) ?></td>
            <td><?= htmlspecialchars($row['location']) ?></td>
            <td><?= htmlspecialchars($row['spots']) ?></td>
            <td><?= htmlspecialchars($row['created_at']) ?></td>
            <td>
              <div class="action-btns">
                <a href="index.php?edit_id=<?= $row['id'] ?>" class="btn-edit">編集</a>
                <form method="POST" action="index.php" style="margin:0; padding:0; background:none;" onsubmit="return confirm('「<?= htmlspecialchars($row['name']) ?>」さんのデータを削除してもよろしいですか？');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="delete_id" value="<?= $row['id'] ?>">
                  <button type="submit" class="btn-delete">削除</button>
                </form>
              </div>
            </td>
          </tr>
        <?php endforeach; ?>
      <?php endif; ?>
    </tbody>
  </table>

  <script>
    // 観光地入力欄を追加するJavaScript処理
    document.getElementById('addSpotBtn').addEventListener('click', () => {
      const container = document.getElementById('spotsContainer');
      const group = document.createElement('div');
      group.className = 'spot-group';

      const input = document.createElement('input');
      input.type = 'text';
      input.name = 'spots[]';
      input.className = 'spot-input';
      input.placeholder = '例：大通公園';

      const removeBtn = document.createElement('button');
      removeBtn.type = 'button';
      removeBtn.className = 'btn-remove';
      removeBtn.textContent = '削除';
      removeBtn.onclick = () => group.remove();

      group.append(input, removeBtn);
      container.appendChild(group);
    });
  </script>
</body>
</html>