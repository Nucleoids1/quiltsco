<?php

declare(strict_types=1);

require_once __DIR__ . '/_functions_test_helpers.php';

assertFunctionFileContract('quilt_information.php', ['quiltInformation', 'quiltLevelLabel', 'quiltRuleTable', 'quiltDescriptionHtml']);

require_once __DIR__ . '/../functions/general.php';
require_once __DIR__ . '/../functions/quilt_information.php';
assertSameValue('あ &amp; &lt;3', quiltDescriptionHtml('あ & <3'), 'Quilt text remains readable.');
assertSameValue('<a href="http://www.getpaint.net">Paint</a>',
    quiltDescriptionHtml('<a href="http://www.getpaint.net">Paint</a>'), 'Keep existing description links.');
assertSameValue('A &amp; B <a href="https://example.org/?x=1&amp;y=2">猫 &amp; 🧵</a>',
    quiltDescriptionHtml('A & B <a href="https://example.org/?x=1&y=2">猫 & 🧵</a>'), 'Escape labels and query separators once.');
assertSameValue('&lt;b&gt;example&lt;/b&gt;', quiltDescriptionHtml('<b>example</b>'), 'Other text is literal.');

finishTest('functions_quilt_information.php');
