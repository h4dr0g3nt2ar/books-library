<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/books" class="btn btn-secondary">← К списку</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger">
        <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= $book === null ? '/books' : '/books/' . $book->id() ?>">
    <div class="row mb-3">
        <div class="col-md-8">
            <label for="title" class="form-label">Название</label>
            <input type="text" name="title" id="title" class="form-control" required
                   value="<?= $book !== null ? htmlspecialchars($book->title()) : htmlspecialchars($old['title'] ?? '') ?>">
        </div>
        <div class="col-md-4">
            <label for="year" class="form-label">Год издания</label>
            <input type="number" name="year" id="year" class="form-control" required
                   value="<?= $book !== null ? $book->year() : htmlspecialchars($old['year'] ?? '') ?>">
        </div>
    </div>

    <div class="row mb-3">
        <div class="col-md-4">
            <label for="binding" class="form-label">Переплёт</label>
            <select name="binding" id="binding" class="form-select">
                <option value="">— Не указан —</option>
                <option value="hardcover" <?= ($book !== null && $book->binding()?->value === 'hardcover') || (isset($old['binding']) && $old['binding'] === 'hardcover') ? 'selected' : '' ?>>Твёрдый</option>
                <option value="paperback" <?= ($book !== null && $book->binding()?->value === 'paperback') || (isset($old['binding']) && $old['binding'] === 'paperback') ? 'selected' : '' ?>>Мягкий</option>
            </select>
        </div>
        <div class="col-md-4">
            <label for="isbn" class="form-label">ISBN</label>
            <input type="text" name="isbn" id="isbn" class="form-control" placeholder="978-..."
                   value="<?= $book !== null ? htmlspecialchars($book->isbn() ?? '') : htmlspecialchars($old['isbn'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label for="pages" class="form-label">Страниц</label>
            <input type="number" name="pages" id="pages" class="form-control" placeholder="350"
                   value="<?= $book !== null ? ($book->pages() ?? '') : htmlspecialchars($old['pages'] ?? '') ?>">
        </div>
        <div class="col-md-2">
            <label for="print_run" class="form-label">Тираж</label>
            <input type="number" name="print_run" id="print_run" class="form-control" placeholder="5000"
                   value="<?= $book !== null ? ($book->printRun() ?? '') : htmlspecialchars($old['print_run'] ?? '') ?>">
        </div>
    </div>

    <!-- Страна, Издательство, Серия -->
    <div class="row mb-3">
        <div class="col-md-4">
            <label for="country_id" class="form-label">Страна издания</label>
            <select name="country_id" id="country_id" class="form-select">
                <option value="">— Не указана —</option>
                <?php foreach ($countries as $country): ?>
                    <?php
                    $isSelected = ($book !== null && $book->countryId() === $country->id())
                        || (isset($old['country_id']) && (int) $old['country_id'] === $country->id());
                    ?>
                    <option value="<?= $country->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                        <?= htmlspecialchars($country->name()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="publisher_id" class="form-label">Издательство</label>
            <select name="publisher_id" id="publisher_id" class="form-select">
                <option value="">— Не указано —</option>
                <?php foreach ($publishers as $publisher): ?>
                    <?php
                    $isSelected = ($book !== null && $book->publisherId() === $publisher->id())
                        || (isset($old['publisher_id']) && (int) $old['publisher_id'] === $publisher->id());
                    ?>
                    <option value="<?= $publisher->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                        <?= htmlspecialchars($publisher->name()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label for="series_id" class="form-label">Серия</label>
            <select name="series_id" id="series_id" class="form-select">
                <option value="">— Не указана —</option>
                <?php foreach ($series as $seriesItem): ?>
                    <?php
                    $isSelected = ($book !== null && $book->seriesId() === $seriesItem->id())
                        || (isset($old['series_id']) && (int) $old['series_id'] === $seriesItem->id());
                    ?>
                    <option value="<?= $seriesItem->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                        <?= htmlspecialchars($seriesItem->name()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <!-- Локация -->
        <div class="row mb-3">
            <div class="col-12">
                <label class="form-label">Местоположение</label>
            </div>
            <div class="col-md-3">
                <select name="location_room" id="location_room" class="form-select">
                    <option value="">— Комната —</option>
                    <?php
                    $rooms = [];
                    foreach ($locations as $loc) {
                        if (!isset($rooms[$loc->room()])) {
                            $rooms[$loc->room()] = $loc->room();
                        }
                    }
                    ?>
                    <?php foreach ($rooms as $roomCode): ?>
                        <option value="<?= $roomCode ?>"><?= $roomCode ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="location_wall" id="location_wall" class="form-select" disabled>
                    <option value="">— Стена —</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="location_shelf" id="location_shelf" class="form-select" disabled>
                    <option value="">— Полка —</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="location_section" id="location_section" class="form-select" disabled>
                    <option value="">— Секция —</option>
                </select>
            </div>
        </div>

        <input type="hidden" name="location_id" id="location_id"
               value="<?= $book !== null && $book->locationId() !== null ? $book->locationId() : '' ?>">

        <script>
            window.ALL_LOCATIONS = <?= json_encode(array_map(
                    function ($loc) {
                        return [
                                'id' => $loc->id(),
                                'room' => $loc->room(),
                                'wall' => $loc->wall(),
                                'shelf' => $loc->shelf(),
                                'section' => $loc->section(),
                        ];
                    },
                    $locations
            )) ?>;

            window.CURRENT_LOCATION_ID = <?= $book !== null && $book->locationId() !== null ? (int) $book->locationId() : 'null' ?>;
        </script>
    </div>

    <div class="mb-3">
        <label for="description" class="form-label">Описание</label>
        <textarea name="description" id="description" class="form-control" rows="4"><?= $book !== null ? htmlspecialchars($book->description() ?? '') : htmlspecialchars($old['description'] ?? '') ?></textarea>
    </div>

    <!-- Авторы -->
    <div class="mb-3">
        <label for="authors" class="form-label">Авторы</label>
        <select name="authorIds[]" id="authors" class="form-select" multiple>
            <?php foreach ($authors as $author): ?>
                <?php
                $isSelected = false;
                if ($book !== null) {
                    $isSelected = in_array($author->id(), $book->authorIds(), true);
                } elseif (isset($old['authorIds'])) {
                    $isSelected = in_array($author->id(), array_map('intval', $old['authorIds']), true);
                }
                ?>
                <option value="<?= $author->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                    <?= htmlspecialchars($author->name()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">Удерживайте Ctrl (Cmd), чтобы выбрать нескольких авторов.</div>
    </div>

    <!-- Переводчики -->
    <div class="mb-3">
        <label for="translators" class="form-label">Переводчики</label>
        <select name="translatorIds[]" id="translators" class="form-select" multiple>
            <?php foreach ($translators as $translator): ?>
                <?php
                $isSelected = false;
                if ($book !== null) {
                    $isSelected = in_array($translator->id(), $book->translatorIds(), true);
                } elseif (isset($old['translatorIds'])) {
                    $isSelected = in_array($translator->id(), array_map('intval', $old['translatorIds']), true);
                }
                ?>
                <option value="<?= $translator->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                    <?= htmlspecialchars($translator->name()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">Удерживайте Ctrl (Cmd), чтобы выбрать нескольких переводчиков.</div>
    </div>

    <div class="mb-3">
        <label for="tags" class="form-label">Теги</label>
        <select name="tagIds[]" id="tags" class="form-select" multiple>
            <?php foreach ($tags as $tag): ?>
                <?php
                $isSelected = false;
                if ($book !== null) {
                    $isSelected = in_array($tag->id(), $book->tagIds(), true);
                } elseif (isset($old['tagIds'])) {
                    $isSelected = in_array($tag->id(), array_map('intval', $old['tagIds']), true);
                }
                ?>
                <option value="<?= $tag->id() ?>" <?= $isSelected ? 'selected' : '' ?>>
                    <?= htmlspecialchars($tag->name()) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <div class="form-text">Удерживайте Ctrl (Cmd) для выбора нескольких.</div>
    </div>

    <button type="submit" class="btn btn-primary">Сохранить</button>
    <a href="/books" class="btn btn-outline-secondary">Отмена</a>
</form>


<script>
    (function () {
        var allLocations = window.ALL_LOCATIONS || [];
        var roomSel = document.getElementById('location_room');
        var wallSel = document.getElementById('location_wall');
        var shelfSel = document.getElementById('location_shelf');
        var sectionSel = document.getElementById('location_section');
        var hiddenId = document.getElementById('location_id');

        function uniqueSorted(arr) {
            var seen = {};
            var result = [];
            for (var i = 0; i < arr.length; i++) {
                if (!seen[arr[i]]) {
                    seen[arr[i]] = true;
                    result.push(arr[i]);
                }
            }
            result.sort(function (a, b) { return a - b; });
            return result;
        }

        function fillSelect(sel, values, placeholder) {
            sel.innerHTML = '';
            var opt = document.createElement('option');
            opt.value = '';
            opt.textContent = placeholder;
            sel.appendChild(opt);

            for (var i = 0; i < values.length; i++) {
                var o = document.createElement('option');
                o.value = values[i];
                o.textContent = values[i];
                sel.appendChild(o);
            }
        }

        function filterLocations(room, wall, shelf) {
            return allLocations.filter(function (loc) {
                if (room && loc.room !== room) return false;
                if (wall && loc.wall !== wall) return false;
                if (shelf && loc.shelf !== parseInt(shelf, 10)) return false;
                return true;
            });
        }

        function updateHidden() {
            var room = roomSel.value;
            var wall = wallSel.value;
            var shelf = shelfSel.value;
            var section = sectionSel.value;

            if (!room || !wall || !shelf) {
                hiddenId.value = '';
                return;
            }

            var sectionInt = section === '' ? 0 : parseInt(section, 10);
            var found = null;
            for (var i = 0; i < allLocations.length; i++) {
                var loc = allLocations[i];
                if (loc.room === room && loc.wall === wall && loc.shelf === parseInt(shelf, 10) && loc.section === sectionInt) {
                    found = loc;
                    break;
                }
            }
            hiddenId.value = found ? found.id : '';
        }

        roomSel.addEventListener('change', function () {
            var room = roomSel.value;
            if (!room) {
                wallSel.disabled = true;
                shelfSel.disabled = true;
                sectionSel.disabled = true;
                fillSelect(wallSel, [], '— Стена —');
                fillSelect(shelfSel, [], '— Полка —');
                fillSelect(sectionSel, [], '— Секция —');
                updateHidden();
                return;
            }

            var walls = uniqueSorted(allLocations
                .filter(function (l) { return l.room === room; })
                .map(function (l) { return l.wall; }));

            fillSelect(wallSel, walls, '— Стена —');
            wallSel.disabled = false;
            shelfSel.disabled = true;
            sectionSel.disabled = true;
            fillSelect(shelfSel, [], '— Полка —');
            fillSelect(sectionSel, [], '— Секция —');
            updateHidden();
        });

        wallSel.addEventListener('change', function () {
            var room = roomSel.value;
            var wall = wallSel.value;
            if (!wall) {
                shelfSel.disabled = true;
                sectionSel.disabled = true;
                fillSelect(shelfSel, [], '— Полка —');
                fillSelect(sectionSel, [], '— Секция —');
                updateHidden();
                return;
            }

            var shelves = uniqueSorted(filterLocations(room, wall, null)
                .map(function (l) { return l.shelf; }));

            fillSelect(shelfSel, shelves, '— Полка —');
            shelfSel.disabled = false;
            sectionSel.disabled = true;
            fillSelect(sectionSel, [], '— Секция —');
            updateHidden();
        });

        shelfSel.addEventListener('change', function () {
            var room = roomSel.value;
            var wall = wallSel.value;
            var shelf = shelfSel.value;

            if (!shelf) {
                sectionSel.disabled = true;
                fillSelect(sectionSel, [], '— Секция —');
                updateHidden();
                return;
            }

            var sections = uniqueSorted(filterLocations(room, wall, shelf)
                .map(function (l) { return l.section; }));

            // Если у всех section = 0 — значит секции нет, disable
            var onlyZero = sections.length === 1 && sections[0] === 0;
            if (onlyZero) {
                fillSelect(sectionSel, [0], '— Секция —');
                sectionSel.value = '0';
                sectionSel.disabled = true;
            } else {
                fillSelect(sectionSel, sections, '— Секция —');
                sectionSel.disabled = false;
            }
            updateHidden();
        });

        sectionSel.addEventListener('change', updateHidden);

        // Инициализация при редактировании существующей книги
        if (window.CURRENT_LOCATION_ID) {
            for (var i = 0; i < allLocations.length; i++) {
                var loc = allLocations[i];
                if (loc.id === window.CURRENT_LOCATION_ID) {
                    // Устанавливаем селекты
                    roomSel.value = loc.room;
                    roomSel.dispatchEvent(new Event('change'));
                    wallSel.value = loc.wall;
                    wallSel.dispatchEvent(new Event('change'));
                    shelfSel.value = String(loc.shelf);
                    shelfSel.dispatchEvent(new Event('change'));
                    sectionSel.value = String(loc.section);
                    updateHidden();
                    break;
                }
            }
        }
    })();
</script>