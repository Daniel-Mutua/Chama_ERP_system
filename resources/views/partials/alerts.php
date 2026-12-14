<?php $validationErrors = flash('errors', []); ?>
<?php $successMessage = flash('success'); ?>
<?php $errorMessage = flash('error'); ?>

<?php if ($successMessage || $errorMessage || !empty($validationErrors)): ?>
    <div class="app-toast-stack" data-toast-stack>
        <?php if ($successMessage): ?>
            <div class="app-toast app-toast--success" data-app-toast>
                <button class="app-toast__close" type="button" data-dismiss-toast aria-label="Close">&times;</button>
                <div class="app-toast__eyebrow">Success</div>
                <div class="app-toast__body"><?= e($successMessage) ?></div>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage): ?>
            <div class="app-toast app-toast--danger" data-app-toast>
                <button class="app-toast__close" type="button" data-dismiss-toast aria-label="Close">&times;</button>
                <div class="app-toast__eyebrow">Action needed</div>
                <div class="app-toast__body"><?= e($errorMessage) ?></div>
            </div>
        <?php endif; ?>

        <?php if (!empty($validationErrors)): ?>
            <div class="app-toast app-toast--warning" data-app-toast>
                <button class="app-toast__close" type="button" data-dismiss-toast aria-label="Close">&times;</button>
                <div class="app-toast__eyebrow">Please review</div>
                <div class="app-toast__body">
                    <div class="mb-2">Please correct the following:</div>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($validationErrors as $fieldErrors): ?>
                            <?php foreach ($fieldErrors as $fieldError): ?>
                                <li><?= e($fieldError) ?></li>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>
