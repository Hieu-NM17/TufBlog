function minimize() {
    var side = document.querySelector('.side');
    if (!side) return;
    side.style.display = (side.style.display == 'none') ? 'block' : 'none';
}

function dropDown() {
    var dd = document.querySelector('.top-bar__profile-dropdown');
    if (!dd) return;
    dd.style.display = (dd.style.display == 'none') ? 'flex' : 'none';
}