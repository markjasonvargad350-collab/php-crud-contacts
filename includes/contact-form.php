<?php
/** @var array $contact */
/** @var array $errors */
?>
<div class="field">
    <label for="name">Name <span class="req">*</span></label>
    <input type="text" id="name" name="name" maxlength="100" required
           value="<?= e($contact['name']) ?>"
           <?= isset($errors['name']) ? 'aria-invalid="true" aria-describedby="name-error"' : '' ?>>
    <?php if (isset($errors['name'])): ?>
        <p class="error" id="name-error"><?= e($errors['name']) ?></p>
    <?php endif; ?>
</div>

<div class="field">
    <label for="email">Email</label>
    <input type="email" id="email" name="email" maxlength="190"
           value="<?= e($contact['email'] ?? '') ?>"
           <?= isset($errors['email']) ? 'aria-invalid="true" aria-describedby="email-error"' : '' ?>>
    <?php if (isset($errors['email'])): ?>
        <p class="error" id="email-error"><?= e($errors['email']) ?></p>
    <?php endif; ?>
</div>

<div class="grid-2">
    <div class="field">
        <label for="phone">Phone</label>
        <input type="tel" id="phone" name="phone" maxlength="30"
               value="<?= e($contact['phone'] ?? '') ?>"
               <?= isset($errors['phone']) ? 'aria-invalid="true" aria-describedby="phone-error"' : '' ?>>
        <?php if (isset($errors['phone'])): ?>
            <p class="error" id="phone-error"><?= e($errors['phone']) ?></p>
        <?php endif; ?>
    </div>

    <div class="field">
        <label for="company">Company</label>
        <input type="text" id="company" name="company" maxlength="120"
               value="<?= e($contact['company'] ?? '') ?>"
               <?= isset($errors['company']) ? 'aria-invalid="true" aria-describedby="company-error"' : '' ?>>
        <?php if (isset($errors['company'])): ?>
            <p class="error" id="company-error"><?= e($errors['company']) ?></p>
        <?php endif; ?>
    </div>
</div>

<div class="field">
    <label for="notes">Notes</label>
    <textarea id="notes" name="notes" rows="4" maxlength="1000"
              <?= isset($errors['notes']) ? 'aria-invalid="true" aria-describedby="notes-error"' : '' ?>><?= e($contact['notes'] ?? '') ?></textarea>
    <?php if (isset($errors['notes'])): ?>
        <p class="error" id="notes-error"><?= e($errors['notes']) ?></p>
    <?php endif; ?>
</div>
