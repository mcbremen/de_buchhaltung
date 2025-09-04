// Reusable Live-Search for tables (rows must have data-index)
(function () {
  if (window.makeTableLiveSearch) return;

  function norm(s) {
    return (s || "").toLowerCase().normalize("NFD").replace(/[\u0300-\u036f]/g, "");
  }
  function getParam(name) {
    var m = new RegExp("[?&]" + name + "=([^&]*)").exec(location.search);
    return m ? decodeURIComponent(m[1].replace(/\+/g, "%20")) : "";
  }
  function setParam(value, route) {
    try {
      var url = new URL(window.location.href);
      if (value) url.searchParams.set("q", value); else url.searchParams.delete("q");
      if (route) url.searchParams.set("route", route);
      history.replaceState(null, "", url.toString());
    } catch (_) { /* ignore on old browsers */ }
  }

  window.makeTableLiveSearch = function (inputSel, tableSel, opts) {
    opts = opts || {};
    var input = document.querySelector(inputSel);
    var table = document.querySelector(tableSel);
    if (!input || !table) return;

    var tbody = table.querySelector("tbody");
    var meta = opts.metaSelector ? document.querySelector(opts.metaSelector) : null;

    function filter() {
      var q = norm(input.value);
      var rows = tbody ? tbody.querySelectorAll("tr") : [];
      var total = 0, visible = 0;

      rows.forEach(function (tr) {
        var idx = tr.getAttribute("data-index");
        if (!idx) { tr.style.display = (q === "" ? "" : "none"); return; }
        total++;
        var hit = (q === "") || norm(idx).indexOf(q) !== -1;
        tr.style.display = hit ? "" : "none";
        if (hit) visible++;
      });

      if (meta) {
        meta.textContent = (q === "")
          ? (total ? (total + " Einträge") : "")
          : (visible + " Treffer für „" + input.value + "“");
      }
      setParam(input.value.trim(), opts.route);
    }

    // Initial: aus ?q= füllen
    var initial = getParam("q");
    if (initial) input.value = initial;
    filter();

    input.addEventListener("input", filter);
  };
})();

// Bootstrap 4 Tooltips global aktivieren
$(function(){ $('[data-toggle="tooltip"]').tooltip({container:'body'}); });
