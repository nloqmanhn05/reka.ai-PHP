<?php
$pageTitle = 'Engineering Projects & Experience | reka.ai';
$pageDescription = 'Battle-tested experience and real-world systems engineered across fintech, operations, and community scale.';
require __DIR__ . '/includes/header.php';
?>
        <main>
            <section class="section" id="experience">
                <div class="container">

                    <div class="section-header">
                        <h3 class="section-eyebrow"> Our Experience</h3>
                        <h2 class="section-title">Battle tested experience,<br /><em>proven outcomes</em></h2>
                        <p class="section-lede">Real-world systems engineered across financial technology,
                            operations, and community scale. Each one began as a hackathon
                            build or a personal project, driven by curiosity and a belief that
                            technology should solve problems people actually face.</p>
                    </div>

                    <div class="team-table-wrap card">
                        <table class="team-table">
                            <tbody>
                                <tr class="project-featured-row">
                                    <td colspan="3">
                                        <a href="https://nloqmanhn05.github.io/zoey/" class="project-card"
                                            target="_blank" rel="noopener noreferrer">
                                            <div class="project-thumb project-thumb-wide">
                                                <video src="assets/projects/zoey.mp4" autoplay loop muted playsinline
                                                    preload="metadata"></video>
                                                <div class="project-overlay">
                                                    <div class="project-title">Zoey AI</div>
                                                    <div class="project-desc">Your Elective Advisor Chatbot</div>
                                                </div>
                                            </div>
                                        </a>
                                    </td>
                                </tr>
                                <tr>
                                    <?php foreach ([
                                        ['https://yesorno1.vercel.app/', 'yesorno', 'Yes Or No', 'A confession through coding'],
                                        ['https://nloqmanhn05.github.io/flower/', 'flower', 'Flower', 'FLower Animation'],
                                        ['https://github.com/nloqmanhn05/Fintech', 'fintech', 'Fintech', 'A smart POS system with integrating AI(Akira) that help you to managed your business.'],
                                    ] as [$href, $video, $title, $desc]): ?>
                                        <td>
                                            <a href="<?= $href ?>" class="project-card" target="_blank"
                                                rel="noopener noreferrer">
                                                <div class="project-thumb">
                                                    <video src="assets/projects/<?= $video ?>.mp4" autoplay loop muted playsinline
                                                        preload="metadata"></video>
                                                    <div class="project-overlay">
                                                        <div class="project-title"><?= $title ?></div>
                                                        <div class="project-desc"><?= $desc ?></div>
                                                    </div>
                                                </div>
                                            </a>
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
