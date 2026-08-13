<?php

require_once 'includes/header.php';

$gid = (int)($_GET['group_id'] ?? 0);

require_group_member($pdo, $gid);

$g = group_workspace_header(
    $pdo,
    $gid,
    'expenses'
);

if (!$g) {
    require_once 'includes/footer.php';
    exit;
}

$search = trim($_GET['search'] ?? '');

$category_id = (int)($_GET['category_id'] ?? 0);

$cats = $pdo
    ->query(
        'SELECT *
         FROM categories
         ORDER BY category_name'
    )
    ->fetchAll();

$expenses = group_expense_list(
    $pdo,
    $gid,
    $search,
    $category_id
);

?>

<div class="card p-3">

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">

        <div>

            <h4 class="fw-bold mb-0">
                Expenses
            </h4>

            <p class="small-muted mb-0">
                Complete expense list for this group.
            </p>

        </div>

        <a
            class="btn btn-primary"
            href="add-expense.php?group_id=<?= $gid ?>"
        >
            + Add Expense
        </a>

    </div>

    <form
        class="row g-2 mb-3"
        method="get"
    >

        <input
            type="hidden"
            name="group_id"
            value="<?= $gid ?>"
        >

        <div class="col-md-6">

            <input
                class="form-control"
                name="search"
                value="<?= e($search) ?>"
                placeholder="Search expense, description, or payer"
            >

        </div>

        <div class="col-md-4">

            <select
                class="form-select"
                name="category_id"
            >

                <option value="0">
                    All Categories
                </option>

                <?php foreach ($cats as $c): ?>

                    <option
                        value="<?= $c['id'] ?>"
                        <?= $category_id === $c['id'] ? 'selected' : '' ?>
                    >
                        <?= e($c['category_name']) ?>
                    </option>

                <?php endforeach; ?>

            </select>

        </div>

        <div class="col-md-2">

            <button class="btn btn-outline-primary w-100">
                Filter
            </button>

        </div>

    </form>

    <div class="table-responsive">

        <table class="table align-middle">

            <tr>

                <th>Date</th>

                <th>Expense</th>

                <th>Category</th>

                <th>Payer</th>

                <th>Members</th>

                <th>Amount</th>

                <th>Action</th>

            </tr>

            <?php foreach ($expenses as $e): ?>

                <tr>

                    <td>
                        <?= e($e['expense_date']) ?>
                    </td>

                    <td>

                        <strong>
                            <?= e($e['expense_name']) ?>
                        </strong>

                        <div class="small-muted">
                            <?= e($e['description']) ?>
                        </div>

                    </td>

                    <td>

                        <span class="badge bg-light text-dark">
                            <?= e($e['category_name']) ?>
                        </span>

                    </td>

                    <td>
                        <?= e($e['payer_name']) ?>
                    </td>

                    <td>
                        <?= $e['participant_count'] ?>
                    </td>

                    <td class="fw-bold">
                        <?= money($e['amount']) ?>
                    </td>

                    <td>

                        <a
                            class="btn btn-sm btn-outline-primary"
                            href="edit-expense.php?id=<?= $e['id'] ?>"
                        >
                            Edit
                        </a>

                    </td>

                </tr>

            <?php endforeach; ?>

            <?php if (!$expenses): ?>

                <tr>

                    <td
                        colspan="7"
                        class="text-center small-muted py-4"
                    >
                        No expenses found.
                    </td>

                </tr>

            <?php endif; ?>

        </table>

    </div>

</div>

<?php

require_once 'includes/footer.php';

?>