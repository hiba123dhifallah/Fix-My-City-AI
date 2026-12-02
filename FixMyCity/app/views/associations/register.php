<nav class="breadcrumb"><a href="<?= url('/associations') ?>">Associations</a> <?= icon('chevron-right') ?> <span>Inscription</span></nav>
<div class="page-header">
    <div>
        <h1>Inscrire une association</h1>
        <p>Votre demande sera examinée par l'administration avant publication.</p>
    </div>
</div>

<form action="<?= url('/associations/inscription') ?>" method="post" enctype="multipart/form-data" class="detail-grid" novalidate data-validate data-loading>
    <?= csrf_field() ?>
    <div class="card reveal">
        <div class="card-body">
            <?php partial('association-form', ['association' => null]); ?>
            <label class="checkbox<?= has_error('certify') ?>">
                <input type="checkbox" name="certify" value="1" required>
                <span>Je certifie être habilité(e) à représenter cette association et que les informations fournies sont exactes.</span>
            </label>
            <?= field_error('certify') ?>
        </div>
    </div>
    <aside class="stack">
        <div class="card reveal" data-delay="100">
            <div class="card-body">
                <?php partial('photo-upload', ['name' => 'logo', 'label' => 'Logo (facultatif)']); ?>
                <div class="info-banner"><?= icon('shield') ?><p>Une fois validée, votre association pourra publier ses activités et créer des campagnes de dons.</p></div>
                <button type="submit" class="btn btn-primary btn-block btn-lg"><span class="btn-label">Envoyer la demande</span> <?= icon('send') ?></button>
            </div>
        </div>
    </aside>
</form>
