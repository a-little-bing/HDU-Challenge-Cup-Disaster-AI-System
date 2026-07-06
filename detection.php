<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
        $error = "请上传有效的图片文件。";
    } else {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'image/gif'];
        if (!in_array($_FILES['image']['type'], $allowed_types)) {
            $error = "只允许上传 JPEG、PNG、GIF 格式的图片。";
        } else {
            $upload_dir = __DIR__ . '/uploads/';
            if (!is_dir($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $filename = uniqid('img_') . '_' . basename($_FILES['image']['name']);
            $target_path = $upload_dir . $filename;

            if (move_uploaded_file($_FILES['image']['tmp_name'], $target_path)) {
                // 调用检测函数，返回中文标签字符串和结果图路径
                list($detected_disaster, $result_img_path) = simulateDetection($target_path);

                ?>
                <!DOCTYPE html>
                <html lang="zh">
                <head>
                    <meta charset="UTF-8" />
                    <title>检测结果 - 天穹灵析</title>
                    <link rel="stylesheet" href="style.css" />
                    <style>
                        .image-row {
                            display: flex;
                            gap: 20px;
                            flex-wrap: wrap;
                            margin-bottom: 20px;
                        }
                        .image-col {
                            flex: 1;
                            min-width: 200px;
                        }
                        .image-col img {
                            max-width: 100%;
                            border-radius: 12px;
                            box-shadow: 0 2px 6px rgba(0,0,0,0.1);
                        }
                    </style>
                </head>
                <body>
                    <h1 class="main-title">检测结果</h1>
                    <div class="page-container">
                      <div class="content-card">
                        <h2>检测结果</h2>
                        <div class="image-row">
                          <div class="image-col">
                            <h4>上传图像</h4>
                            <img src="uploads/<?php echo htmlspecialchars($filename); ?>" alt="上传图片" />
                          </div>
                          <div class="image-col">
                            <h4>检测后图像</h4>
                            <?php if ($result_img_path && file_exists($result_img_path)) {
                                // 处理Windows路径兼容，转成URL用斜杠
                                $result_img_url = str_replace('\\', '/', $result_img_path);
                                // 如果结果图路径是绝对路径，转换成相对URL，假设在项目目录下
                                $project_root = realpath(__DIR__);
                                $result_img_url = str_replace($project_root . '/', '', $result_img_url);
                            ?>
                            <img src="<?php echo htmlspecialchars($result_img_url); ?>" alt="检测结果图" />
                            <?php } else { ?>
                              <p>检测结果图片未找到。</p>
                            <?php } ?>
                          </div>
                        </div>
                        <h3>检测到的灾害类型：</h3>
                        <p style="font-size:1.4rem; color:#00ffcc;"><?php echo htmlspecialchars($detected_disaster); ?></p>
                      </div>
                      <a href="detection.html" class="back-button">← 返回灾害检测页面</a>
                    </div>
                </body>
                </html>
                <?php
                exit;
            } else {
                $error = "文件上传失败，请重试。";
            }
        }
    }
} else {
    $error = "非法访问。";
}

function simulateDetection($image_path) {
    $python = 'python';  // 或 'python3'，根据你环境调整
    $script = __DIR__ . '/detect.py';
    $command = "$python $script " . escapeshellarg($image_path);
    $output = shell_exec($command);

    file_put_contents('debug_log.txt', "CMD: $command\nOUTPUT: $output");

    if ($output) {
        $result = json_decode($output, true);
        if ($result && isset($result['detections'])) {
            // 英文标签到中文映射
            $label_map = [
                'fire' => '火灾',
                'minor_damage' => '火灾',
                'flooding_destroyed' => '洪水',
                'earthquake' => '地震',
                'damaged_house' => '地震',
                'collapsed_building' => '地震',
                'smoke' => '火灾',
                'water' => '洪水',
                'unknown' => '未知灾害'
            ];

            $translated = array_map(function($label) use ($label_map) {
                return $label_map[$label] ?? $label;  // 找不到就保留英文
            }, $result['detections']);

            $translated = array_unique($translated);
            $disaster_cn = implode(', ', $translated);

            $result_img_path = $result['result_image'] ?? '';

            return [$disaster_cn, $result_img_path];
        }
    }
    return ["检测失败或无结果", ''];
}
?>
<!DOCTYPE html>
<html lang="zh">
<head>
  <meta charset="UTF-8" />
  <title>错误 - 天穹灵析</title>
  <link rel="stylesheet" href="style.css" />
</head>
<body>
  <h1 class="main-title">发生错误</h1>
  <div class="page-container">
    <div class="content-card" style="color:#f44336;">
      <p><?php echo htmlspecialchars($error); ?></p>
      <a href="detection.html" class="back-button">← 返回灾害检测页面</a>
    </div>
  </div>
</body>
</html>
