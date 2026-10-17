function addEditIngredient() {

    const container = document.getElementById(
        'editIngredientContainer'
    );

    if (!container) {
        console.error(
            'editIngredientContainer not found'
        );
        return;
    }

    const row = document.createElement('div');

    row.className =
        'ingredient-row edit-ingredient-row';

    row.innerHTML = `
        <input
            type="text"
            name="ingredient_name[]"
            placeholder="Ingredient"
            required
        >

        <input
            type="text"
            name="ingredient_quantity[]"
            placeholder="Quantity"
            required
        >

        <select
            name="ingredient_unit[]"
            required
        >
            <option value="">
                Unit
            </option>

            <option value="Gram">
                Gram
            </option>

            <option value="Kilogram">
                Kilogram
            </option>

            <option value="Millilitre">
                Millilitre
            </option>

            <option value="Litre">
                Litre
            </option>

            <option value="Teaspoon">
                Teaspoon
            </option>

            <option value="Tablespoon">
                Tablespoon
            </option>

            <option value="Cup">
                Cup
            </option>

            <option value="Piece">
                Piece
            </option>
        </select>

        <button
            type="button"
            class="remove-edit-ingredient-btn"
            onclick="removeEditIngredient(this)"
        >
            ×
        </button>
    `;

    container.appendChild(row);
}


function removeEditIngredient(button) {

    const container = document.getElementById(
        'editIngredientContainer'
    );

    if (!container) {
        console.error(
            'editIngredientContainer not found'
        );
        return;
    }

    const rows = container.querySelectorAll(
        '.edit-ingredient-row'
    );

    if (rows.length <= 3) {

        alert(
            'A recipe must have at least 3 ingredients.'
        );

        return;
    }

    const row = button.closest(
        '.edit-ingredient-row'
    );

    if (row) {
        row.remove();
    }
}