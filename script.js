var jokeForm = document.getElementById("jokeForm");
var topicInput = document.getElementById("topicInput");
var jokeButton = document.getElementById("jokeButton");
var jokeResult = document.getElementById("jokeResult");
var loadingText = document.getElementById("loadingText");

function showMessage(message, isError) {
  jokeResult.classList.remove("show");
  jokeResult.classList.toggle("error", isError);
  jokeResult.textContent = message;

  window.requestAnimationFrame(function () {
    jokeResult.classList.add("show");
  });
}

function setLoading(isLoading) {
  loadingText.classList.toggle("hidden", !isLoading);
  jokeButton.disabled = isLoading;
  jokeButton.textContent = isLoading ? "Making Joke..." : "Make Joke";
}

jokeForm.addEventListener("submit", function (event) {
  event.preventDefault();

  var topic = topicInput.value.trim();

  // Main change: empty input is handled before calling PHP.
  if (topic === "") {
    showMessage("Please type a question or topic first.", true);
    return;
  }

  setLoading(true);
  showMessage("", false);

  // Main change: the API key never appears in JavaScript.
  // JavaScript only sends the user's topic to the PHP file.
  fetch("joke.php", {
    method: "POST",
    headers: {
      "Content-Type": "application/json"
    },
    body: JSON.stringify({
      topic: topic
    })
  })
    .then(function (response) {
      return response.json();
    })
    .then(function (data) {
      if (data.success && data.joke) {
        showMessage(data.joke, false);
      } else {
        showMessage(data.error || "Sorry, no joke came back.", true);
      }
    })
    .catch(function () {
      showMessage("Something went wrong while asking for a joke.", true);
    })
    .finally(function () {
      setLoading(false);
    });
});
