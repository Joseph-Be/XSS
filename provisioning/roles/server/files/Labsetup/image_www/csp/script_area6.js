/* Harmless trusted-origin demonstration: no data access or external requests. */
document.getElementById('area6').textContent = 'ALLOWED — TRUSTED ORIGIN';
document.getElementById('task7-observation').textContent =
  'The browser executed a script from example70.com because that origin is trusted by script-src.';
