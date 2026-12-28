<?php
$pageTitle = 'Contact Our Team | reka.ai';
$pageDescription = 'Meet and contact the founding engineering and operations team behind reka.ai.';
require __DIR__ . '/includes/header.php';
?>
    <main>
      <section class="section contact-team-section" id="team-contact">
        <div class="container">

          <div class="section-header">
            <h3 class="section-eyebrow">Our Reka</h3>
            <h2 class="section-title">Meet the <em>builders</em> behind reka.ai</h2>
            <p class="section-lede">Whether it's a question, an idea, or just curiosity about AI, we'd love to hear from
              you. Share what's on your mind, challenge our thinking, or simply say hello. Every conversation helps us
              learn, and we're always glad to hear how others see technology shaping their work and their community.</p>
          </div>

          <div class="team-table-wrap card">
            <table class="team-table">
              <tbody>
                <tr>
                  <?php foreach ([
                    [1, 'Loqman Hakim', '2250509', 'Nur Loqman Hakim Bin Mohd Nasir', 'loqman@reka.ai'],
                    [2, 'Aniq', '2250497', 'Nor Aniq Bin Nor Azim ', 'aniq@reka.ai'],
                    [3, 'peter', '2250515', 'Peter Chan Wei Soon', 'peter@reka.ai'],
                  ] as [$n, $alt, $role, $name, $email]): ?>
                    <td>
                      <div class="member-photo">
                        <img src="assets/team/member-<?= $n ?>.png" alt="<?= $alt ?>" />
                      </div>
                      <div class="member-info">
                        <span class="member-role"><?= $role ?></span>
                        <h4 class="member-name"><?= $name ?></h4>
                        <a href="mailto:<?= $email ?>" class="member-email"><?= $email ?></a>
                      </div>
                    </td>
                  <?php endforeach; ?>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </section>
    </main>
<?php require __DIR__ . '/includes/footer.php'; ?>
