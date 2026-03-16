<?php
// public/index.php
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Adulting — Choose Age Group</title>
  <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
  <div class="container">
    <div class="topbar">
      <div class="brand">Adulting</div>
    </div>

    <div class="hero">
      <h1>Choose your age group</h1>
      <p>
        Select the section that matches you. You’ll see categories with images, then problems with solutions.
      </p>
    </div>

    <div class="section">
      <div class="grid cols-2">
        <!-- 18+ -->
        <a class="card" href="categories.php?age=adult">
          <div class="img">
            <!-- For now using a simple gradient block (no image).
                 Later you can also make admin upload age images if you want -->
            <img alt="18+"
              src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1200' height='675'%3E%3Cdefs%3E%3CradialGradient id='g' cx='30%25' cy='20%25'%3E%3Cstop offset='0%25' stop-color='%235865F2' stop-opacity='0.9'/%3E%3Cstop offset='70%25' stop-color='%230b1220' stop-opacity='1'/%3E%3C/radialGradient%3E%3C/defs%3E%3Crect width='100%25' height='100%25' fill='url(%23g)'/%3E%3Ctext x='50%25' y='52%25' text-anchor='middle' font-family='Arial' font-size='68' fill='%23ffffff'%3E18%2B%3C/text%3E%3C/svg%3E">
          </div>
          <div class="body">
            <p class="title">18+ (University & Adult Life)</p>
            <p class="meta">Study • Career • Money • Mental health • Relationships</p>
            <div style="margin-top:12px;">
              <span class="btn">Enter</span>
            </div>
          </div>
        </a>

        <!-- Below 18 -->
        <a class="card" href="categories.php?age=teen">
          <div class="img">
            <img alt="Below 18"
              src="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='1200' height='675'%3E%3Cdefs%3E%3CradialGradient id='g' cx='30%25' cy='20%25'%3E%3Cstop offset='0%25' stop-color='%2322c55e' stop-opacity='0.9'/%3E%3Cstop offset='70%25' stop-color='%230b1220' stop-opacity='1'/%3E%3C/radialGradient%3E%3C/defs%3E%3Crect width='100%25' height='100%25' fill='url(%23g)'/%3E%3Ctext x='50%25' y='52%25' text-anchor='middle' font-family='Arial' font-size='58' fill='%23ffffff'%3EBelow 18%3C/text%3E%3C/svg%3E">
          </div>
          <div class="body">
            <p class="title">Below 18 (Teen Life)</p>
            <p class="meta">School • Social media • Confidence • Family • Safety</p>
            <div style="margin-top:12px;">
              <span class="btn">Enter</span>
            </div>
          </div>
        </a>
      </div>

      <div class="footer">
        <strong>Note:</strong> This site provides guidance, not medical treatment.
        If someone is in immediate danger, contact local emergency services.
      </div>
    </div>
  </div>
</body>
</html>