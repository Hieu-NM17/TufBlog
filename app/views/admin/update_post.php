<form class="vstack gap-3" data-bs-validate novalidate>

    <div class="form-field">
        <label for="fieldText" class="form-label">ID</label>
        <input type="email" class="form-control" id="fieldText" placeholder="1">
    </div>

    <div class="form-field">
        <label for="fieldText" class="form-label">User ID</label>
        <input type="email" class="form-control" id="fieldText" placeholder="1">
    </div>

    <div class="form-field">
        <label for="fieldText" class="form-label">Category ID</label>
        <input type="email" class="form-control" id="fieldText" placeholder="1">
    </div>

    <div class="form-field">
        <label for="fieldTextarea" class="form-label">Content</label>
        <textarea class="form-control" id="fieldTextarea" rows="3"></textarea>
        <div class="form-text">
            Be sure to include relevant details.
        </div>
    </div>

    <div class="form-field w-10">
        <label for="fieldSelect" class="form-label">Status</label>
        <select class="form-control" id="fieldSelect">
            <option selected>Choose one…</option>
            <option value="1">Published</option>
            <option value="2">Draft</option>
        </select>
    </div>

    <button class="btn btn-solid theme-primary align-self-start" type="submit">Submit</button>
</form>