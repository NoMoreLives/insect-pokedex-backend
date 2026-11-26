import os

# Set before the app reads its settings; environment beats .env.
os.environ["IDENTIFIER_TOKEN"] = "test-token-for-pytest"
os.environ["CLASSIFIER"] = "stub"
