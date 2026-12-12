<?php
/**
 * DB-less tests of the llms.txt builder: the rich text to Markdown conversion (expSlashLlmsMarkdown) and the
 * settings reference (expSlashLlmsBuilder::iniReference, iniCompact, maskSecret).
 * Run: php extension/sevenx_slash/tests/llms.php   Exit 0 when every test passes.
 *
 * @copyright Copyright (C) 2024 - 2026 7x. All rights reserved.
 * @license https://www.gnu.org/licenses/gpl-2.0.txt GNU General Public License v2 (or any later version)
 * @package sevenx_slash
 */
require_once __DIR__ . '/../classes/expslashllmsmarkdown.php';
require_once __DIR__ . '/../classes/expslashllmsbuilder.php';

$failed = 0;
$count = 0;
function llms_test( $name, $ok, $detail = '' )
{
    global $failed, $count;
    $count++;
    if ( !$ok )
        $failed++;
    echo ( $ok ? 'PASS ' : 'FAIL ' ) . $name . ( !$ok && $detail !== '' ? "\n     got: " . str_replace( "\n", "\n          ", $detail ) : '' ) . "\n";
}

$resolver = function ( $type, $id ) {
    return $type === 'node' ? 'https://example.com/page-' . $id : ( $type === 'url' ? 'https://example.org/' . $id : '' );
};
$md = new expSlashLlmsMarkdown( 'https://example.com', 3, $resolver );
$xml = '<?xml version="1.0" encoding="utf-8"?><section xmlns:custom="http://ez.no/namespaces/ezpublish3/custom/">'
     . '<paragraph>Intro with <strong>bold</strong>, <emphasize>stress</emphasize> and a <link node_id="7">page</link>.</paragraph>'
     . '<section><header>First</header><paragraph>Text <link url_id="3">out</link>.</paragraph>'
     . '<paragraph><ul><li><paragraph>one</paragraph></li><li><paragraph>two<ol><li><paragraph>a</paragraph></li></ol></paragraph></li></ul></paragraph>'
     . '<section><header>Deeper</header><paragraph><literal class="code">x = 1
y = 2</literal></paragraph></section></section>'
     . '<section><header>Table</header><paragraph><table><tr><th><paragraph>A</paragraph></th><th><paragraph>B</paragraph></th></tr>'
     . '<tr><td><paragraph>1 | 2</paragraph></td><td><paragraph>3</paragraph></td></tr></table></paragraph></section></section>';
$out = $md->convert( $xml );

llms_test( 'inline emphasis and node link', strpos( $out, 'Intro with **bold**, *stress* and a [page](https://example.com/page-7).' ) === 0, $out );
llms_test( 'outer section header at the base level', strpos( $out, "\n### First\n" ) !== false, $out );
llms_test( 'nested section one level deeper', strpos( $out, "\n#### Deeper\n" ) !== false, $out );
llms_test( 'url table link', strpos( $out, '[out](https://example.org/3)' ) !== false, $out );
llms_test( 'nested lists', strpos( $out, "- one\n- two\n  1. a" ) !== false, $out );
llms_test( 'literal as a fenced block', strpos( $out, "```\nx = 1\ny = 2\n```" ) !== false, $out );
llms_test( 'table with header row and escaped pipe', strpos( $out, "| A | B |\n|---|---|\n| 1 \\| 2 | 3 |" ) !== false, $out );
llms_test( 'plain text drops markup', $md->plain( $xml ) !== '' && strpos( $md->plain( $xml ), 'Intro with bold, stress and a page.' ) === 0, $md->plain( $xml ) );
llms_test( 'empty and broken input give nothing', $md->convert( '' ) === '' && $md->convert( '<section><paragraph>' ) === '' );
llms_test( 'word count', expSlashLlmsMarkdown::wordCount( " one two\nthree  " ) === 3 );

$ini = "<?php /* #?ini charset=\"utf-8\"?\n# The block\n[VoteSettings]\n# What it does.\nAjaxVote=enabled\n# A list\nPaths[]\nPaths[]=/a\nPaths[]=/b\n#Commented=out\n"
     . "[TokenSettings]\n# The key\nSecret=abc123\nTTL=604800\n[LlmsTxt_x]\nTitle=hidden\n*/ ?>";
$builder = new expSlashLlmsBuilder( array() );
$reference = $builder->iniReference( $ini, '/^LlmsTxt/' );
llms_test( 'block with its comment', strpos( $reference, '`[VoteSettings]` The block' ) !== false, $reference );
llms_test( 'setting with default and comment', strpos( $reference, '- `AjaxVote=enabled`: What it does.' ) !== false, $reference );
llms_test( 'array setting gathers its values', strpos( $reference, '- `Paths[]`: `/a`, `/b`. A list' ) !== false, $reference );
llms_test( 'commented-out settings are left out', strpos( $reference, 'Commented' ) === false, $reference );
llms_test( 'secrets are masked', strpos( $reference, 'abc123' ) === false && strpos( $reference, '`Secret=<your own value>`' ) !== false, $reference );
llms_test( 'skipped blocks are left out', strpos( $reference, 'LlmsTxt_x' ) === false && strpos( $reference, 'hidden' ) === false, $reference );
$compact = $builder->iniCompact( $ini, '/^LlmsTxt/' );
llms_test( 'compact reference', $compact === '[VoteSettings] `AjaxVote=enabled`, `Paths[]` = `/a`, `/b`; [TokenSettings] `Secret=<your own value>`, `TTL=604800`', $compact );
llms_test( 'empty secret stays empty', expSlashLlmsBuilder::maskSecret( 'Secret', '' ) === '' );

echo "\n" . ( $count - $failed ) . " of $count passed\n";
exit( $failed ? 1 : 0 );
