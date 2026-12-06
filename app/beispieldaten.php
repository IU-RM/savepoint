<?php
declare(strict_types=1);

function beispieldatenAnlegen(PDO $pdo, string $adminPasswort): void
{
    abfrage($pdo, 'INSERT INTO users (username, email, password_hash, role) VALUES (?, ?, ?, ?)',
        ['DemoAdmin', 'admin@example.invalid', password_hash($adminPasswort, PASSWORD_DEFAULT), 'admin']);

    $nutzerIds = [];
    foreach (['JoyMint', 'Kieselbit', 'ModulFuchs', 'PixelMotte', 'QuestKlee', 'Rasterfarn', 'SlotEule', 'WolkenByte'] as $name) {
        $email = strtolower($name) . '@example.invalid';
        abfrage($pdo, 'INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)',
            [$name, $email, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT)]);
        $nutzerIds[$name] = (int) $pdo->lastInsertId();
    }

    $daten = [
        ['nintendo', 'Nintendo', 'Switch, Handhelds und Nintendo-Spiele', [
            [
                'Welches Koop-Spiel taugt für einen gemeinsamen Abend?', 'JoyMint', '2026-12-05', 'Wir suchen ein Spiel für zwei Personen an einer Konsole. Eine von uns spielt regelmäßig, die andere eher selten. Wir haben zwei Controller und möchten ohne lange Einleitung zusammen loslegen.' . "\n\n" . 'Gut wäre etwas, bei dem man nach einer halben Stunde aufhören und am nächsten Abend weiterspielen kann. Was hat bei euch funktioniert?',
                [
                    ['PixelMotte', 'Snipperclips hat bei uns gut funktioniert. Die Rätsel sind kurz, und man kann sich für jede Lösung so viel Zeit nehmen, wie man möchte.'],
                    ['WolkenByte', 'Wenn es etwas Ruhigeres sein soll, würde ich Captain Toad ausprobieren. Man kann gemeinsam in kleinen Levels spielen und die Kamera in Ruhe drehen.'],
                    ['ModulFuchs', 'In Mario Kart kann man erst mal zwei oder drei Rennen spielen. Uns haben die Fahrhilfen beim Einstieg geholfen.'],
                ],
            ],
            [
                'Was spielt ihr am liebsten im Handheld-Modus?', 'Rasterfarn', '2026-12-03', 'Für die Bahn suche ich etwas, bei dem die Schrift gut lesbar bleibt und ich schnell pausieren kann. Mich interessieren vor allem eure Erfahrungen mit kleineren Spielen.',
                [
                    ['JoyMint', 'Picross passt für mich gut. Ich spiele meistens ein paar Rätsel und kann direkt wieder aufhören.'],
                ],
            ],
            [
                'Zelda erkunden – Karte nutzen oder einfach los?', 'Kieselbit', '2026-12-01', 'Ich merke, dass ich mit selbst gesetzten Markierungen mehr entdecke als beim Abarbeiten der Karte. Was ist für euch ein guter Mittelweg?',
                [],
            ],
        ]],
        ['playstation', 'PlayStation', 'PS5, Spiele und Trophäen', [
            [
                'Welche kurzen Spiele machen auf PS5 Spaß?', 'QuestKlee', '2026-12-05', 'Ich suche ein Spiel für ein ruhiges Wochenende und würde es gern in ungefähr fünf Stunden durchspielen. Genre ist offen.',
                [
                    ['WolkenByte', 'Chicory ist für mich ein guter Kandidat, falls dich Zeichnen und Rätseln interessieren. Ich habe es in mehreren kurzen Sitzungen gespielt.'],
                ],
            ],
            [
                'Welche DualSense-Einstellungen nutzt ihr?', 'PixelMotte', '2026-12-03', 'In einigen Spielen mag ich adaptive Trigger, bei langen Sessions werden sie mir manchmal zu anstrengend. Mich interessiert, was ihr standardmäßig anlasst.',
                [
                    ['QuestKlee', 'Ich stelle die Trigger etwas schwächer ein und lasse Vibration für Rückmeldungen im Spiel aktiv.'],
                ],
            ],
            [
                'Spielt ihr beim ersten Durchlauf auf Trophäen?', 'ModulFuchs', '2026-12-01', 'Bei Storyspielen schaue ich mir die Liste inzwischen erst am Ende an. So bleibe ich bei der Geschichte. Wie handhabt ihr das?',
                [],
            ],
        ]],
        ['xbox', 'Xbox', 'Konsolen, Game Pass und Multiplayer', [
            [
                'Wie behaltet ihr im Game Pass den Überblick?', 'SlotEule', '2026-12-04', 'Meine Merkliste ist ziemlich lang. Was hilft euch, ein Spiel auszuwählen und es auch mal zu Ende zu spielen?',
                [
                    ['Kieselbit', 'Ich halte zwei Plätze frei, einen für ein längeres Spiel und einen für etwas, das ich in kurzen Runden spielen kann.'],
                ],
            ],
            [
                'Welche Spiele profitieren für euch von Quick Resume?', 'Kieselbit', '2026-12-02', 'Bei Einzelspieler-Spielen finde ich den schnellen Wechsel praktisch. Welche Genres eignen sich bei euch im Alltag besonders gut dafür?',
                [
                    ['SlotEule', 'Für Einzelspieler-Rennspiele ist es bei mir am nützlichsten. So kann ich zwischen einem Rennen und etwas ganz anderem wechseln.'],
                ],
            ],
            [
                'Ideen für lokalen Multiplayer auf Xbox', 'Rasterfarn', '2026-11-30', 'Wir brauchen etwas für drei Personen am selben Bildschirm. Habt ihr ein Spiel, das auch mit unterschiedlich viel Erfahrung Spaß macht?',
                [],
            ],
        ]],
        ['pc', 'PC', 'PC-Spiele, Technik und Einstellungen', [
            [
                'Stabile 60 FPS – welche Einstellungen dreht ihr zuerst runter?', 'WolkenByte', '2026-12-05', 'Mein Rechner schafft in dichten Szenen keine stabilen 60 FPS. Mir geht es vor allem um gleichmäßige Bildzeiten. Welche Grafikregler bringen bei euch viel, ohne dass das Bild zu stark leidet?',
                [
                    ['ModulFuchs', 'Ich würde bei Schatten und volumetrischen Effekten anfangen. Ich ändere immer nur eine Einstellung und teste dann dieselbe Szene.'],
                    ['Rasterfarn', 'Bei Rucklern hilft mir ein Blick auf die Auslastung. Wenn schon die CPU am Limit ist, bringt weniger Auflösung oft wenig.'],
                ],
            ],
            [
                'Kleine PC-Spiele für unterwegs', 'Rasterfarn', '2026-12-04', 'Ich sammle Vorschläge für Spiele, die mit Controller funktionieren und sich auf dem Steam Deck gut in Etappen spielen lassen.',
                [
                    ['SlotEule', 'Bei mir klappt Slay the Spire gut. Die einzelnen Kämpfe geben einen natürlichen Punkt zum Pausieren.'],
                ],
            ],
            [
                'Mods schon beim ersten Durchlauf?', 'JoyMint', '2026-12-01', 'Ich bin unsicher, ob ich direkt Komfort-Mods aktiviere. Was empfehlt ihr Leuten, die ein älteres PC-Spiel zum ersten Mal starten?',
                [],
            ],
        ]],
        ['retro', 'Retro-Gaming', 'Klassiker, Retro-Konsolen und Arcade', [
            [
                'Alte Konsole am modernen Fernseher – welcher Adapter lohnt sich?', 'ModulFuchs', '2026-12-04', 'Ich habe mein altes Super Nintendo wieder angeschlossen. Am aktuellen Fernseher wirkt das Bild verwaschen. Mich interessieren eure Erfahrungen mit Röhrenbildschirm oder einem Adapter mit sauberer Skalierung.',
                [
                    ['PixelMotte', 'Ich nutze einen kleinen Röhrenfernseher. Die Darstellung gefällt mir, allerdings braucht man Platz und die Anschlüsse müssen zur Konsole passen.'],
                    ['QuestKlee', 'Für mich war ein guter Adapter praktischer. Im Spielemodus wirkt die Steuerung am Fernseher deutlich direkter.'],
                ],
            ],
            [
                'An welchen Arcade-Automaten erinnert ihr euch zuerst?', 'Kieselbit', '2026-12-02', 'Bei mir war es ein Rennspiel mit zwei Sitzen in einer Bowlinghalle. An das Spiel selbst erinnere ich mich kaum noch, an das Lenkrad aber sofort.',
                [
                    ['SlotEule', 'Bei mir war es ein Flipper neben einer Eisdiele. Ich wollte immer wissen, wie man an die Extra-Kugel kommt.'],
                ],
            ],
            [
                'Welche DOS-Spiele machen heute noch Spaß?', 'WolkenByte', '2026-11-30', 'Mich interessieren Klassiker, die sich auch ohne viel Nostalgie gut spielen. Kennt ihr Titel, deren Steuerung und Rätsel gut gealtert sind?',
                [],
            ],
        ]],
    ];

    foreach ($daten as [$symbol, $kategorie, $beschreibung, $themen]) {
        abfrage($pdo, 'INSERT INTO categories (name, description, icon) VALUES (?, ?, ?)',
            [$kategorie, $beschreibung, $symbol]);
        $kategorieId = (int) $pdo->lastInsertId();

        foreach ($themen as [$titel, $autor, $datum, $inhalt, $antworten]) {
            abfrage($pdo, 'INSERT INTO topics (category_id, user_id, title, body, created_at) VALUES (?, ?, ?, ?, ?)',
                [$kategorieId, $nutzerIds[$autor], $titel, $inhalt, $datum . ' 09:12:00']);
            $themaId = (int) $pdo->lastInsertId();

            foreach ($antworten as $index => [$autor, $antwort]) {
                $zeit = $datum . sprintf(' 10:%02d:00', 7 + $index * 15);
                abfrage($pdo, 'INSERT INTO posts (topic_id, user_id, body, created_at) VALUES (?, ?, ?, ?)',
                    [$themaId, $nutzerIds[$autor], $antwort, $zeit]);
            }
        }
    }
}
