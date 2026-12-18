/* =====================================================================
   Module 2 - live search on the Browse page (dynamic content update)

   When the user types or changes a filter, we wait 300 ms (debounce),
   call skills_search.php with fetch(), and rebuild the result cards
   WITHOUT reloading the page. Text is inserted with textContent, never
   innerHTML, so a skill title like <script> is shown as plain text.
   ===================================================================== */
(function () {
    'use strict';

    var form = document.getElementById('skill-filters');
    var results = document.getElementById('skill-results');
    var countLabel = document.getElementById('result-count');
    if (!form || !results) { return; }

    var endpoint = results.dataset.endpoint;
    var viewUrl = results.dataset.viewUrl;
    var timer = null;

    function capitalize(text) { return text.charAt(0).toUpperCase() + text.slice(1); }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) { node.className = className; }
        if (text !== undefined) { node.textContent = text; }
        return node;
    }

    function buildCard(skill) {
        var card = el('article', 'card skill-card');
        var h3 = el('h3');
        var link = el('a', '', skill.title);
        link.href = viewUrl + skill.skill_id;
        h3.appendChild(link);
        card.appendChild(h3);

        var meta = el('div', 'skill-meta');
        meta.appendChild(el('span', 'tag', skill.category_name));
        meta.appendChild(el('span', 'tag', capitalize(skill.level)));
        card.appendChild(meta);

        card.appendChild(el('p', 'small', skill.description));
        var by = 'by ' + skill.instructor_name + (skill.instructor_city ? ' · ' + skill.instructor_city : '');
        card.appendChild(el('p', 'small muted mb-0', by));
        return card;
    }

    function render(data) {
        results.replaceChildren();
        var old = document.getElementById('no-results');
        if (old) { old.remove(); }

        data.skills.forEach(function (skill) { results.appendChild(buildCard(skill)); });
        countLabel.textContent = data.count + ' skill(s) found';

        if (data.count === 0) {
            var empty = el('div', 'card empty', 'No skills match your search.');
            empty.id = 'no-results';
            results.insertAdjacentElement('afterend', empty);
        }
    }

    function search() {
        var params = new URLSearchParams(new FormData(form));
        // keep the address bar in sync so the search can be bookmarked / refreshed
        history.replaceState(null, '', '?' + params.toString());

        fetch(endpoint + '?' + params.toString(), { headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (!response.ok) { throw new Error('HTTP ' + response.status); }
                return response.json();
            })
            .then(render)
            .catch(function () {
                countLabel.textContent = 'Search failed. Please try again.';
            });
    }

    function scheduleSearch() {
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    }

    form.addEventListener('input', scheduleSearch);
    form.addEventListener('change', scheduleSearch);
    form.addEventListener('submit', function (event) { event.preventDefault(); search(); });
})();
