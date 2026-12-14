<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Notifications</h1>
        <p class="small-muted mb-0">Payment confirmations, contribution reminders, loan updates, and approval alerts.</p>
    </div>
    <form method="post" action="<?= e(url('notifications/read-all')) ?>">
        <?= csrf_field() ?>
        <button class="btn btn-outline-dark" type="submit">Mark all read</button>
    </form>
</div>

<div class="app-card">
    <div class="section-title">Notification center</div>
    <div class="daraja-log-list">
        <?php foreach ($notifications as $notification): ?>
            <?php
                $isUnread = empty($notification['read_at']);
                $badgeClass = $isUnread ? 'text-bg-primary' : 'text-bg-light';
            ?>
            <article class="daraja-log-card">
                <div class="daraja-log-card__top">
                    <div>
                        <div class="daraja-log-card__title"><?= e($notification['title']) ?></div>
                        <div class="small-muted">
                            <?= e(format_date($notification['created_at'], 'd M Y H:i')) ?>
                            <?php if (!empty($notification['full_name'])): ?>
                                | <?= e($notification['full_name']) ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <span class="badge <?= e($badgeClass) ?>"><?= e($isUnread ? 'unread' : 'read') ?></span>
                </div>
                <div class="daraja-log-card__result"><?= e($notification['message']) ?></div>
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                    <span class="badge text-bg-light"><?= e(str_replace('_', ' ', $notification['type'])) ?></span>
                    <div class="d-flex gap-2">
                        <?php if (!empty($notification['action_url'])): ?>
                            <a class="btn btn-sm btn-primary" href="<?= e($notification['action_url']) ?>">Open</a>
                        <?php endif; ?>
                        <?php if ($isUnread): ?>
                            <form method="post" action="<?= e(url('notifications/' . $notification['id'] . '/read')) ?>">
                                <?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-dark" type="submit">Mark read</button>
                            </form>
                        <?php endif; ?>
                        <form
                            method="post"
                            action="<?= e(url('notifications/' . $notification['id'])) ?>"
                            data-confirm-title="Delete notification"
                            data-confirm-message="Delete this notification from your portal?"
                            data-confirm-label="Delete"
                            data-confirm-variant="danger"
                        >
                            <?= csrf_field() ?>
                            <?= method_field('DELETE') ?>
                            <button class="btn btn-sm btn-outline-danger" type="submit">Delete</button>
                        </form>
                    </div>
                </div>
            </article>
        <?php endforeach; ?>
        <?php if (empty($notifications)): ?>
            <div class="text-center small-muted py-4">No notifications yet.</div>
        <?php endif; ?>
    </div>
</div>
