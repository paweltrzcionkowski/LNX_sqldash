document.addEventListener("DOMContentLoaded", function() {
    const container = document.getElementById("sql_editor_container");
    const form = document.getElementById("sql_form");
    const hiddenInput = document.getElementById("sql_query_hidden");

    if (!container || !form || !hiddenInput) return; 

    // Ostatnio wykonane zapytanie przekazuje PHP w atrybucie data-query
    const initialValue = form.dataset.query || "";

    // Inicjalizacja CodeMirror bezpośrednio wewnątrz diva
    const editor = CodeMirror(container, {
        value: initialValue,
        mode: "text/x-mysql",
        theme: "abbott",
        lineNumbers: true,
        indentWithTabs: false,
        smartIndent: false,
        matchBrackets: true,
        extraKeys: {
            "Ctrl-Space": "autocomplete"
        }
    });

    // Automatyczne pokazywanie podpowiedzi podczas pisania słów
    editor.on("inputRead", function(cm, change) {
        if (change.text[0].match(/[a-zA-Z._]/)) {
            cm.showHint({ completeSingle: false });
        }
    });

    // Obsługa wysyłania formularza
    form.addEventListener("submit", function(e) {
        const queryContent = editor.getValue().trim();

        if (queryContent === "") {
            e.preventDefault(); 
            editor.setValue(""); 
            alert("Wpisz jakieś zapytanie SQL przed wysłaniem!");
            return false;
        }

        // Pakujemy czysty string prosto do ukrytego inputa formularza
        hiddenInput.value = queryContent;
    });

    // Obsługa przycisku Reset
    const resetBtn = document.getElementById("reset_btn");
    if (resetBtn) {
        resetBtn.addEventListener("click", function() {
            editor.setValue("");
        });
    }
});
