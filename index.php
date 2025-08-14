<?php
ini_set('memory_limit', '1024M');

require 'vendor/autoload.php';

use Smalot\PdfParser\Parser;
function findParagraphWithKeyword($pdfPath, $keyword) {
    $parser = new Parser();
    $pdf = $parser->parseFile($pdfPath);

    $pages = $pdf->getPages();
    $results = [];

    foreach ($pages as $pageIndex => $page) {
        $text = $page->getText();
        $text = preg_replace("/\r\n|\r/", "\n", $text);

        $offset = 0;
        while (($pos = stripos($text, $keyword, $offset)) !== false) {
            // Find start of paragraph
            $start = strrpos(substr($text, 0, $pos), "\n");
            if ($start === false) $start = 0;

            // Find end of paragraph
            $end1 = strpos($text, "\n\n", $pos);
            $end = $end1 !== false ? $end1 : strlen($text);

            $chunk = substr($text, $start, $end - $start);
            $chunk = preg_replace("/\n+/", " ", trim($chunk));

            if (!in_array($chunk, array_column($results, 'paragraph'))) {
                $results[] = [
                    'paragraph' => $chunk,
                    'page' => $pageIndex + 1 // pages are zero-indexed
                ];
            }

            $offset = $end;
        }
    }

    return $results;
}
?>


<!DOCTYPE html>
<html>
<head>
    <title>PDF Paragraph Search</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; }
        input[type=text] { width: 300px; padding: 5px; }
        input[type=submit] { padding: 5px 10px; }
        .result { margin-top: 20px; background: #f8f8f8; padding: 15px; border-radius: 5px; }
    </style>
</head>
<body>

<h2>Search in PDF</h2>

<form method="get" action="">
    <input type="text" name="q" placeholder="Enter keyword" value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>" required>
    <input type="submit" value="Search">
</form>

<?php
if (!empty($_GET['q'])) {
    $keyword = $_GET['q'];
    $pdfFile = 'ocr_document.pdf';

    $paragraphs = findParagraphWithKeyword($pdfFile, $keyword);

    if (!empty($paragraphs)) {
        echo "<h3>Results for '<em>" . htmlspecialchars($keyword) . "</em>':</h3>";
        foreach ($paragraphs as $p) {
            echo "<div class='result'>";
            echo nl2br(htmlspecialchars($p['paragraph']));
            echo "<br><br>";
            echo "<a href='{$pdfFile}#page={$p['page']}' target='_blank'>Click here to view in PDF (Page {$p['page']})</a>";
            echo "</div>";
        }
    }else {
        echo "<p>No results found for '<em>" . htmlspecialchars($keyword) . "</em>'.</p>";
    }
}
?>

</body>
</html>