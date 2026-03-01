<?php
function haeTulokset($vuosi)
{
    $kuukausi = array("01" => "Tammikuu", "02" => "Helmikuu", "03" => "Maaliskuu", "04" => "Huhtikuu", "05" => "Toukokuu", "06" => "Kesäkuu", "07" => "Heinäkuu", "08" => "Elokuu", "09" => "Syyskuu", "10" => "Lokakuu", "11" => "Marraskuu", "12" => "Joulukuu");

    require 'tk_kredentiaalit.php';

    try {
        $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password);

        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $stmt = $conn->prepare("
            SELECT 
                T.*,
                COUNT(O.Os_ID) AS Oslkm,
                SUM(O.Varahevonen='1') AS Varahevosia,
                SUM(O.Varahevonen='0') AS Osallistujia
            FROM Tilaisuus T
            LEFT JOIN Osallistuminen O 
                ON O.Til_ID = T.Til_ID

                AND NOT EXISTS (
                    SELECT 1
                    FROM AlueidenTuomarit alt
                    LEFT JOIN TuomareidenTauot tt ON tt.VRL = alt.VRL
                    WHERE alt.VRL = O.VRL
                    AND (
                            tt.Alku IS NULL
                        OR tt.Alku >= CURDATE()
                        OR (tt.Alku <= CURDATE() AND tt.Loppu <= CURDATE())
                    )
                )

                AND NOT EXISTS (
                    SELECT 1
                    FROM Keikkatuomari kei
                    WHERE kei.Til_ID = T.Til_ID
                    AND kei.VRL = O.VRL
                )

            WHERE YEAR(T.Pvm) = (?)
            AND T.IlmoAlku <= CURDATE()
            GROUP BY T.Til_ID
            ORDER BY T.Pvm DESC;
        ");
        $stmt->execute([$vuosi]);
        $tils = $stmt->fetchAll();

        date_default_timezone_set('Europe/Helsinki');

        if (count($tils) > 0) {
            echo "<tr><th colspan=\"4\">" . $vuosi . "</th></tr>";
        }

        foreach ($tils as $til) {
            if ($til['Til_ID'] != "") {


                echo "<tr>\n<td>\n";
                echo date('d.m.Y', strtotime($til['Pvm'])) . "\n</td>\n";
                echo "<td>\n";
                echo (!empty($til['Otsikko']) ? $til['Otsikko'] : $kuukausi[date('m', strtotime($til['Pvm']))] . "n tilaisuus");
                echo "\n</td>\n";
                echo "<td>\n";
                if ($til['Tulokset'] != "") {
                    echo "<a href=\"" . $til['Tulokset'] . "\" target=\"new\">Tulokset tulleet " . date('d.m.', strtotime($til['Valmis'])) . "</a>\n</td>\n";
                } else if ($til['IlmoLoppu'] >= date('Y-m-d')) {
                    echo "<i>Ilmoittautuminen on vielä avoinna</i>\n</td>\n";
                } else {
                    echo "<i>Odottaa tuloksia</i>\n</td>\n";
                }
                echo "<td class=\"text-right\">\nOsallistujia ";
                $varsinaiset = (int)$til['Osallistujia'];
                $varat = (int)$til['Varahevosia'];
                $max = (int)$til['Maxos'];
                $yht = $varsinaiset + $varat;

                if ($max > 0 && $yht > $max) {
                    echo $max . " <small class=\"text-black-50\">& jonossa " . ($yht - $max) . "</small>";
                } else {
                    echo $varsinaiset;

                    if ($max > 0 && $varsinaiset < $max && $varat > 0) {
                        $mahtuuVaroista = min($varat, $max - $varsinaiset);
                        if ($mahtuuVaroista > 0) {
                            echo "<sub>+" . $mahtuuVaroista . "</sub>";
                        }
                    }
                }

                echo " / " . $max . "\n</td>\n</tr>\n";
            }
        }
    } catch (PDOException $e) {
        echo "<tr><td colspan=\"4\">Tulosten haku epäonnistui.<br>" . $sql . "<br>" . $e->getMessage() . "</td></tr>";
    }

    $conn = null;
}
