var confirmMsg = 'Do you really want to';
function confirmLink(theLink, theReason) {
    if (confirmMsg == '')
    {
        return true;
    }
    var isConfirmed = confirm(confirmMsg + ':\n' + theReason);
    return isConfirmed;
}

function ajaxPost(url, returnId)
{
    if (!returnId)
    {
        if (window.console && console.warn) {
            console.warn('ajaxPost requires a returnId');
        }
        return false;
    }
    jQuery.post(url, { csrf_token: csrfToken }, function(responseText) {
        document.getElementById(returnId).innerHTML = responseText;
    });
    return false;
}
function ajaxPostAppend(url, returnId, before, after, todo)
{
    jQuery.post(url, { csrf_token: csrfToken }, function(responseText) {
        if (todo == 'value') {
            document.getElementById(returnId).value = document.getElementById(returnId).value + before + responseText + after;
        } else {
            document.getElementById(returnId).innerHTML = document.getElementById(returnId).innerHTML + before + responseText + after;
        }
    });
    return false;
}
function serializeForm(formId)
{
    var form = document.getElementById(formId);
    if (!form)
    {
        return '';
    }
    var fields = [];
    for (var i = 0; i < form.elements.length; i++)
    {
        var el = form.elements[i];
        if (!el.name || el.disabled)
        {
            continue;
        }
        if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked)
        {
            continue;
        }
        fields.push(encodeURIComponent(el.name) + '=' + encodeURIComponent(el.value));
    }
    return fields.join('&');
}
function ajaxPostSerialization(url, formId, returnId)
{
    if (!returnId)
    {
        if (window.console && console.warn) {
            console.warn('ajaxPostSerialization requires a returnId');
        }
        return false;
    }
    var data = 'csrf_token=' + encodeURIComponent(csrfToken);
    var serialized = serializeForm(formId);
    if (serialized)
    {
        data += '&' + serialized;
    }
    jQuery.post(url, data, function(responseText) {
        document.getElementById(returnId).innerHTML = responseText;
    });
    return false;
}

function ajaxJson(url)
{
    jQuery.post(url, { csrf_token: csrfToken }, function(responseText) {
        try {
            var data = responseText;
            var response = (typeof data === 'string') ? JSON.parse(data) : data;
            if (response && response.actions && Array.isArray(response.actions)) {
                for (var i = 0; i < response.actions.length; i++) {
                    var action = response.actions[i];
                    var element = document.getElementById(action.id);
                    if (!element) {
                        continue;
                    }
                    if (action.action === 'update') {
                        element.innerHTML = action.content;
                    } else if (action.action === 'show') {
                        element.style.display = action.display || 'block';
                    } else if (action.action === 'hide') {
                        element.style.display = 'none';
                    } else if (action.action === 'value') {
                        element.value = action.content;
                    }
                }
            }
        }
        catch (e) {
            if (window.console && console.error) {
                console.error('AJAX JSON parse error:', e);
            }
        }
    });
    return false;
}

function toggle(itemName)
{
    var obj = document.getElementById(itemName);
    if (obj.style.display == 'none')
    {
        obj.style.display = 'block';
        obj.focus();
    }
    else
    {
        obj.style.display = 'none';
    }
}
function toggleInline(itemName)
{
    var obj = document.getElementById(itemName);
    if (obj.style.display == 'none')
    {
        obj.style.display = 'inline';
        obj.focus();
    }
    else
    {
        obj.style.display = 'none';
    }
}

// Keep every section visible if JavaScript is unavailable. CSS only collapses it on small screens.
document.querySelectorAll('button.compact-toggle[aria-expanded]').forEach(function (button) {
    const panel = document.getElementById(button.getAttribute('aria-controls'));
    if (!panel) return;
    button.hidden = false;
    panel.classList.add('compact-closed');
    button.addEventListener('click', function () {
        const closed = panel.classList.toggle('compact-closed');
        button.setAttribute('aria-expanded', String(!closed));
    });
});

(function () {
    const view = document.getElementById('quilt-view');
    if (!view) return;
    const grid = view.querySelector('.quilt-tiles-grid');
    const fit = document.getElementById('fit-quilt');
    const find = document.getElementById('find-tile');
    const choices = Array.from(grid.querySelectorAll('a[href^="?s=tile_checkout&"]'));
    let fitted = false;
    let next = 0;
    function resize() {
        grid.style.zoom = '';
        const width = grid.offsetWidth;
        fit.hidden = width <= view.clientWidth;
        if (fitted && !fit.hidden) grid.style.zoom = String(view.clientWidth / width);
        fit.textContent = fitted ? 'Restore zoom' : 'Fit quilt';
        fit.parentElement.hidden = fit.hidden && find.hidden;
    }
    find.hidden = choices.length === 0;
    fit.addEventListener('click', function () {
        fitted = !fitted;
        resize();
    });
    find.addEventListener('click', function () {
        // Moving focus never reserves the tile. Checkout requires activating its link.
        fitted = false;
        resize();
        const link = choices[next];
        next = (next + 1) % choices.length;
        link.focus({ preventScroll: true });
        link.scrollIntoView({ block: 'center', inline: 'center' });
    });
    resize();
    window.addEventListener('resize', resize);
})();
