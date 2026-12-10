<div class="d-flex justify-content-between align-items-center mb-4">
    <h1><?= htmlspecialchars($title) ?></h1>
    <a href="/authors" class="btn btn-secondary">← К списку</a>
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

<form method="post" action="<?= $author === null ? '/authors' : '/authors/' . $author->id() ?>" enctype="multipart/form-data">
    <div class="mb-3">
        <label for="title" class="form-label">Имя автора</label>
        <input type="text" name="name" id="name" class="form-control" required
               value="<?= $author !== null ? htmlspecialchars($author->name()) : '' ?>">
    </div>

    <div class="mb-3">
        <label class="form-label">Фото автора</label>
        <input type="file" name="photo" class="form-control" accept="image/*">
        <?php if ($author !== null && $author->photoPath() !== null): ?>
            <div class="mt-2">
                <img src="/<?= htmlspecialchars($author->photoPath()) ?>"
                     alt="Текущее фото"
                     style="max-height: 100px;">
            </div>
        <?php endif; ?>
    </div>
    <div class="mb-3">
        <label for="country_id" class="form-label">Страна автора</label>
        <select name="country_id" id="country_id" class="form-select js-select2">
            <option value="">— Не указана —</option>
            <?php foreach ($countries as $country): ?>
                <option value="<?= $country->id() ?>"
                        <?= $author !== null && $author->countryId() === $country->id() ? 'selected' : '' ?>>
                    <?= htmlspecialchars($country->name()) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="row mb-3">
        <div class="col-md-6">
            <label for="birth_year" class="form-label">Год рождения</label>
            <input type="number" name="birth_year" id="birth_year" class="form-control"
                   placeholder="например, 1828"
                   value="<?= $author !== null && method_exists($author, 'birthYear') ? ($author->birthYear() ?? '') : '' ?>">
        </div>
        <div class="col-md-6">
            <label for="death_year" class="form-label">Год смерти</label>
            <input type="number" name="death_year" id="death_year" class="form-control"
                   placeholder="например, 1910"
                   value="<?= $author !== null && method_exists($author, 'deathYear') ? ($author->deathYear() ?? '') : '' ?>">
        </div>
    </div>
    <div class="mb-3">
        <label for="description" class="form-label">Описание</label>
        <textarea name="description" id="description" class="form-control" rows="4"><?= $author !== null ? htmlspecialchars($author->description() ?? '') : '' ?></textarea>
    </div>
    <button type="submit" class="btn btn-primary">Сохранить</button>
    <a href="/authors" class="btn btn-outline-secondary">Отмена</a>




</form>
