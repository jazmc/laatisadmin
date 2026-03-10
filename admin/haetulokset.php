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

                SUM(
                    CASE 
                        WHEN O.Os_ID IS NOT NULL
                        AND O.Varahevonen = '0'
                        AND O.VRL NOT IN (
                            SELECT alt.VRL
                            FROM AlueidenTuomarit alt
                            LEFT JOIN TuomareidenTauot tt ON tt.VRL = alt.VRL
                            WHERE (
                                tt.Alku IS NULL
                                OR tt.Alku >= CURRENT_DATE
                                OR (tt.Alku <= CURRENT_DATE AND tt.Loppu <= CURRENT_DATE)
                            )

                            UNION

                            SELECT kei.VRL 
                            FROM Keikkatuomari kei 
                            WHERE kei.Til_ID = T.Til_ID
                        )
                        THEN 1 ELSE 0
                    END
                ) AS Osallistujia,

                SUM(
                    CASE 
                        WHEN O.Os_ID IS NOT NULL
                        AND O.Varahevonen = '1'
                        AND O.VRL NOT IN (
                            SELECT alt.VRL
                            FROM AlueidenTuomarit alt
                            LEFT JOIN TuomareidenTauot tt ON tt.VRL = alt.VRL
                            WHERE (
                                tt.Alku IS NULL
                                OR tt.Alku >= CURRENT_DATE
                                OR (tt.Alku <= CURRENT_DATE AND tt.Loppu <= CURRENT_DATE)
                            )

                            UNION

                            SELECT kei.VRL 
                            FROM Keikkatuomari kei 
                            WHERE kei.Til_ID = T.Til_ID
                        )
                        THEN 1 ELSE 0
                    END
                ) AS Varahevosia,

                SUM(
                    CASE 
                        WHEN O.Os_ID IS NOT NULL
                        AND (
                            O.VRL IN (
                                SELECT alt.VRL
                                FROM AlueidenTuomarit alt
                                LEFT JOIN TuomareidenTauot tt ON tt.VRL = alt.VRL
                                WHERE (
                                    tt.Alku IS NULL
                                    OR tt.Alku >= CURRENT_DATE
                                    OR (tt.Alku <= CURRENT_DATE AND tt.Loppu <= CURRENT_DATE)
                                )
                            )
                            OR O.VRL IN (
                                SELECT kei.VRL 
                                FROM Keikkatuomari kei 
                                WHERE kei.Til_ID = T.Til_ID
                            )
                        )
                        THEN 1 ELSE 0
                    END
                ) AS Tuomarihevosia

            FROM Tilaisuus T
            LEFT JOIN Osallistuminen O ON O.Til_ID = T.Til_ID
            WHERE YEAR(T.Pvm) = (?)
            AND T.IlmoAlku <= CURDATE()
            GROUP BY T.Til_ID
            ORDER BY T.Pvm DESC;
        ");
        $stmt->execute([$vuosi]);
        $tils = $stmt->fetchAll(PDO::FETCH_ASSOC);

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
                $tuomarihevoset = (int)$til['Tuomarihevosia'];
                $max = (int)$til['Maxos'];

                $tavallisetYht = $varsinaiset + $varat;

                if ($max > 0 && $tavallisetYht > $max) {
                    $jonossa = $tavallisetYht - $max;

                    echo $max . " <small class=\"text-black-50\">& jonossa " . $jonossa;

                    if ($tuomarihevoset > 0) {
                        echo "+" . $tuomarihevoset;
                    }

                    echo "</small>";
                } else {
                    echo $varsinaiset;

                    if ($max > 0 && $varsinaiset < $max && $varat > 0) {
                        $mahtuuVaroista = min($varat, $max - $varsinaiset);
                        if ($mahtuuVaroista > 0) {
                            echo "+" . $mahtuuVaroista;
                        }
                    }

                    if ($tuomarihevoset > 0) {
                        echo " <sub>+ " . $tuomarihevoset . "</sub>";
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
