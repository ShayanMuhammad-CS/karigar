<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
$selectedRole       = old('role', 'customer');
$errors             = session('errors') ?? [];
$selectedServiceIds = array_map('intval', (array) old('service_ids', []));
?>
<div class="row justify-content-center mt-3">
    <div class="col-md-10 col-lg-8">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Create a Karigar Account</h1>
                <form action="<?= site_url('register') ?>" method="post" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="role" class="form-label">Account Type <span class="text-danger">*</span></label>
                        <select class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>" id="role" name="role" required>
                            <option value="customer" <?= $selectedRole === 'customer' ? 'selected' : '' ?>>Customer (Book local services)</option>
                            <option value="provider" <?= $selectedRole === 'provider' ? 'selected' : '' ?>>Service Provider (Offer services &amp; quote jobs)</option>
                        </select>
                        <?php if (isset($errors['role'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['role']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= esc(old('name')) ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone Number <span class="text-danger">*</span></label>
                            <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>" id="phone" name="phone" value="<?= esc(old('phone')) ?>" placeholder="+92-300-1234567" required>
                            <?php if (isset($errors['phone'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['phone']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address <span class="text-danger">*</span></label>
                        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= esc(old('email')) ?>" required>
                        <?php if (isset($errors['email'])): ?>
                            <div class="invalid-feedback"><?= esc($errors['email']) ?></div>
                        <?php endif; ?>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>" id="password" name="password" minlength="8" required>
                            <div class="form-text">Minimum 8 characters.</div>
                            <?php if (isset($errors['password'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['password']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirm" class="form-label">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>" id="password_confirm" name="password_confirm" minlength="8" required>
                            <?php if (isset($errors['password_confirm'])): ?>
                                <div class="invalid-feedback"><?= esc($errors['password_confirm']) ?></div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="provider-fields" class="border rounded p-3 mb-3 bg-light <?= $selectedRole === 'provider' ? '' : 'd-none' ?>">
                        <h2 class="h6 mb-3">Service Provider Professional Information</h2>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label for="city" class="form-label">City <span class="text-danger">*</span></label>
                                <input type="text" class="form-control provider-input <?= isset($errors['city']) ? 'is-invalid' : '' ?>" id="city" name="city" value="<?= esc(old('city')) ?>" placeholder="e.g., Islamabad">
                                <?php if (isset($errors['city'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['city']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-md-6">
                                <label for="experience" class="form-label">Years of Experience <span class="text-danger">*</span></label>
                                <input type="number" class="form-control provider-input <?= isset($errors['experience']) ? 'is-invalid' : '' ?>" id="experience" name="experience" min="0" max="60" value="<?= esc(old('experience', '0')) ?>">
                                <?php if (isset($errors['experience'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['experience']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-12">
                                <label for="service_areas" class="form-label">Service Areas <span class="text-danger">*</span></label>
                                <input type="text" class="form-control provider-input <?= isset($errors['service_areas']) ? 'is-invalid' : '' ?>" id="service_areas" name="service_areas" value="<?= esc(old('service_areas')) ?>" placeholder="e.g., F-6, F-7, G-9">
                                <?php if (isset($errors['service_areas'])): ?>
                                    <div class="invalid-feedback"><?= esc($errors['service_areas']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mt-3">
                            <label class="form-label d-block">Services Offered <span class="text-danger">*</span></label>
                            <div class="form-text mb-2">Select one or more services you provide.</div>
                            <?php if (isset($errors['service_ids'])): ?>
                                <div class="alert alert-danger py-2 px-3 small mb-2"><?= esc($errors['service_ids']) ?></div>
                            <?php endif; ?>

                            <?php if (! empty($groupedServices)): ?>
                                <div class="row g-3">
                                    <?php foreach ($groupedServices as $group): ?>
                                        <div class="col-md-6">
                                            <div class="border rounded bg-white p-2 h-100">
                                                <div class="fw-semibold small text-primary mb-2"><?= esc($group['category_name']) ?></div>
                                                <?php foreach ($group['services'] as $service): ?>
                                                    <?php $sid = (int) $service['id']; ?>
                                                    <div class="form-check">
                                                        <input
                                                            class="form-check-input"
                                                            type="checkbox"
                                                            name="service_ids[]"
                                                            value="<?= $sid ?>"
                                                            id="reg-service-<?= $sid ?>"
                                                            <?= in_array($sid, $selectedServiceIds, true) ? 'checked' : '' ?>
                                                        >
                                                        <label class="form-check-label small" for="reg-service-<?= $sid ?>">
                                                            <?= esc($service['name']) ?>
                                                        </label>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <p class="text-muted small mb-0">No active services are currently available.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary w-100">Register</button>
                </form>

                <hr class="my-4">
                <p class="text-center text-muted mb-0 small">
                    Already have an account? <a href="<?= site_url('login') ?>">Sign in</a>
                </p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$(function () {
    function syncProviderFields() {
        var isProvider = $('#role').val() === 'provider';
        $('#provider-fields').toggleClass('d-none', !isProvider);
        $('.provider-input').prop('required', isProvider);
    }

    $('#role').on('change', syncProviderFields);
    syncProviderFields();
});
</script>
<?= $this->endSection() ?>
