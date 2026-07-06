<?php
// qa.php
// 处理灾害问答提交，简单模拟回答返回

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $question = trim($_POST['question'] ?? '');

    if (empty($question)) {
        $error = "请输入问题内容。";
    } else {
        // 模拟调用智能问答接口
        $answer = simulateAnswer($question);
        
        // 展示问答结果
        ?>
        <!DOCTYPE html>
        <html lang="zh">
        <head>
            <meta charset="UTF-8" />
            <title>问答结果 - 天穹灵析</title>
            <link rel="stylesheet" href="style.css" />
        </head>
        <body>
            <h1 class="main-title">问答结果</h1>
            <div class="page-container">
              <div class="content-card">
                <h2>您的问题：</h2>
                <p><?php echo nl2br(htmlspecialchars($question)); ?></p>

                <h2>智能回答：</h2>
                <div class="qa-answer-container">
  <div class="qa-answer-box">
    <p><strong>您的问题：</strong></p>
    <p><?php echo htmlspecialchars($question, ENT_QUOTES, 'UTF-8'); ?></p>

    <p><strong>智能回答：</strong></p>
    <p><?php echo nl2br(htmlspecialchars($answer, ENT_QUOTES, 'UTF-8')); ?></p>
  </div>

  <video class="ai-agent-video" autoplay muted loop playsinline style="max-width: 240px;">
    <source src="videos/ai_agent.mp4" type="video/mp4">
    您的浏览器不支持视频播放。
  </video>
</div>


              </div>
              <a href="qa.html" class="back-button">← 返回灾害问答页面</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
} else {
    $error = "非法访问。";
}

function simulateAnswer($q) {
    $escaped_q = escapeshellarg($q);  // 安全转义参数
    $command = "python ask_model.py $escaped_q";
    $output = shell_exec($command);
    if (!mb_check_encoding($output, 'UTF-8')) {
    $output = mb_convert_encoding($output, 'UTF-8', 'GBK,ISO-8859-1,ASCII');
}

    // 转码处理乱码（增加这一行）
    $output = mb_convert_encoding($output, "UTF-8", "auto");


    // 写入日志方便调试
    file_put_contents("log.txt", "执行命令: $command\n输出内容: $output\n", FILE_APPEND);

    if (!$output || strlen(trim($output)) === 0) {
        return "抱歉，AI模型暂时无法响应您的问题。";
    }

    return trim($output);
}




// 发生错误，显示错误页面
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
      <a href="qa.html" class="back-button">← 返回灾害问答页面</a>
    </div>
  </div>
</body>
</html>
