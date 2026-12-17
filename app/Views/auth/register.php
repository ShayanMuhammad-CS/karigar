<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php $selectedRole = old('role', 'customer'); ?>
<div class="row justify-content-center mt-3">
    <div class="col-md-8 col-lg-6">
        <div class="card shadow-sm border-0">
            <div class="card-body p-4">
                <h1 class="h4 mb-3">Create a Karigar Account</h1>
                <form action="<?= site_url('register') ?>" method="post" novalidate>
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label for="role" class="form-label">Account Type</label>
                        <select class="form-select" id="role" name="role" required>
                            <option value="customer" <?= $selectedRole === 'customer' ? 'selected' : '' ?>>Customer (Book local services)</option>
                            <option value="provider" <?= $selectedRole === 'provider' ? 'selected' : '' ?>>Service Provider (Offer services &amp; quote jobs)</option>
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="name" class="form-label">Full Name</label>
                            <input type="text" class="form-control" id="name" name="name" value="<?= esc(old('name')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="phone" class="form-label">Phone (optional)</label>
                            <input type="text" class="form-control" id="phone" name="phone" value="<?= esc(old('phone')) ?>" placeholder="+92-300-1234567">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email address</label>
                        <input type="email" class="form-control" id="email" name="email" value="<?= esc(old('email')) ?>" required>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="password" class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" name="password" minlength="8" required>
                            <div class="form-text">Minimum 8 characters.</div>
                        </div>
                        <div class="col-md-6">
                            <label for="password_confirm" class="form-label">Confirm Password</label>
                            <input type="password" class="form-control" id="password_confirm" name="password_confirm" minlength="8" required>
                        </div>
                    </div>

                    <div id="provider-fields" class="border rounded p-3 mb-3 bg-light <?= $selectedRole === 'provider' ? '' : 'd-none' ?>">
                        <h2 class="h6 mb-3">Service Provider Details</h2>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="city" class="form-label">City</label>
                                <input type="text" class="form-control provider-input" id="city" name="city" value="<?= esc(old('city')) ?>" placeholder="e.g., Islamabad">
                            </div>
                            <div class="col-md-6">
                                <label for="experience" class="form-label">Years of Experience</label>
                                <input type="number" class="form-control" id="experience" name="experience" min="0" max="60" value="<?= esc(old('experience', '0')) ?>">
                            </div>
                            <div class="col-12">
                                <label for="service_areas" class="form-label">Service Areas</label>
                                <input type="text" class="form-control provider-input" id="service_areas" name="service_areas" value="<?= esc(old('service_areas')) ?>" placeholder="e.g., F-6, F-7, G-9">
                            </div>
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
