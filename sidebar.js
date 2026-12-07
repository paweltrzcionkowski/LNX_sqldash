// Drzewo w bocznym panelu. Wszystkie nazwy wstawiane są przez textContent (bez HTML).
document.addEventListener("DOMContentLoaded", function () {
    const sidebar = document.getElementById("sidebar");
    if (!sidebar) return;

    const currentDb = sidebar.dataset.db;
    const currentTable = sidebar.dataset.table;

    // Zapamiętujemy rozwinięte gałęzie, żeby nie zwijały się po przejściu na inną stronę
    let open = new Set();
    try { open = new Set(JSON.parse(sessionStorage.getItem("tree_open") || "[]")); } catch (e) {}
    function remember(key, isOpen) {
        isOpen ? open.add(key) : open.delete(key);
        try { sessionStorage.setItem("tree_open", JSON.stringify([...open])); } catch (e) {}
    }

    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    async function load(params) {
        const response = await fetch("tree.php", { method: "POST", body: new URLSearchParams(params) });
        const data = await response.json();
        if (data.error) throw new Error(data.error);
        return data;
    }

    function openTable(db, table) {
        const form = el("form");
        form.method = "POST";
        form.action = "table_view.php";
        for (const [name, value] of [["db_name", db], ["table", table]]) {
            const input = el("input");
            input.type = "hidden";
            input.name = name;
            input.value = value;
            form.appendChild(input);
        }
        document.body.appendChild(form);
        form.submit();
    }

    // Podpina rozwijanie do przycisku; zawartość budowana jest przy pierwszym otwarciu
    function expandable(li, button, key, build) {
        const sign = button.querySelector(".sign");
        let box = null;

        async function set(isOpen) {
            button.setAttribute("aria-expanded", isOpen);
            sign.textContent = isOpen ? "−" : "+";
            remember(key, isOpen);
            if (box) { box.hidden = !isOpen; return; }
            if (!isOpen) return;

            box = el("div", "branch");
            box.appendChild(el("div", "note", "Ładowanie…"));
            li.appendChild(box);
            try {
                const content = await build();
                box.replaceChildren(content);
            } catch (e) {
                box.replaceChildren(el("div", "note error", "Nie udało się wczytać: " + e.message));
                const failed = box;
                box = null; // kolejne kliknięcie spróbuje ponownie
                button.addEventListener("click", () => failed.remove(), { once: true });
            }
        }

        button.addEventListener("click", () => set(button.getAttribute("aria-expanded") !== "true"));
        return set;
    }

    function tableNode(db, table, isView) {
        const li = el("li");
        const row = el("div", "row");
        const toggle = el("button", "plus");
        toggle.type = "button";
        toggle.title = "Pokaż kolumny";
        toggle.setAttribute("aria-expanded", "false");
        toggle.appendChild(el("span", "sign", "+"));

        const name = el("button", "name", table);
        name.type = "button";
        name.addEventListener("click", () => openTable(db, table));
        if (db === currentDb && table === currentTable) name.classList.add("current");

        row.append(toggle, name);
        li.appendChild(row);

        const key = JSON.stringify([db, table]);
        const set = expandable(li, toggle, key, async () => {
            const data = await load({ db: db, table: table });
            const list = el("ul", "columns");
            for (const col of data.columns) {
                const item = el("li");
                const label = el("span", "col-name", col.name);
                if (col.key === "PRI") label.classList.add("primary");
                const type = el("span", "col-type", col.type);
                type.title = col.full;
                item.append(label, type);
                list.appendChild(item);
            }
            return list;
        });
        if (open.has(key)) set(true);
        return li;
    }

    function section(title, count) {
        const details = el("details", "section");
        details.appendChild(el("summary", "", title + " (" + count + ")"));
        return details;
    }

    function keepState(details, key, openByDefault) {
        details.open = open.has(key) || (openByDefault && !open.has("closed:" + key));
        details.addEventListener("toggle", () => {
            remember(key, details.open);
            remember("closed:" + key, !details.open);
        });
    }

    async function databaseContent(db) {
        const data = await load({ db: db });
        const wrap = el("div");

        const tables = section("Tabele", data.tables.length);
        const tableList = el("ul");
        data.tables.forEach(t => tableList.appendChild(tableNode(db, t, false)));
        tables.appendChild(tableList);
        keepState(tables, "tables:" + db, true);
        wrap.appendChild(tables);

        const indexes = section("Indeksy", data.indexes.length);
        const indexList = el("ul", "indexes");
        for (const index of data.indexes) {
            const item = el("li");
            item.appendChild(el("span", "col-name", index.table + " · " + index.name));
            const kind = index.name === "PRIMARY" ? "PK" : (index.unique ? "UQ" : "IDX");
            item.appendChild(el("span", "col-type", kind));
            item.appendChild(el("small", "", index.columns.join(", ")));
            indexList.appendChild(item);
        }
        indexes.appendChild(indexList);
        keepState(indexes, "indexes:" + db, false);
        wrap.appendChild(indexes);

        // Sekcja widoków tylko wtedy, gdy baza je ma
        if (data.views.length) {
            const views = section("Widoki", data.views.length);
            const viewList = el("ul");
            data.views.forEach(v => viewList.appendChild(tableNode(db, v, true)));
            views.appendChild(viewList);
            keepState(views, "views:" + db, false);
            wrap.appendChild(views);
        }
        return wrap;
    }

    sidebar.querySelectorAll(".db-node").forEach(li => {
        const db = li.dataset.db;
        const button = li.querySelector(".toggle");
        const key = "db:" + db;
        const set = expandable(li, button, key, () => databaseContent(db));
        if (db === currentDb) li.querySelector(".db-link").classList.add("current");
        if (db === currentDb || open.has(key)) set(true);
    });
});
