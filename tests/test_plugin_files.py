import json
import unittest
from pathlib import Path

ROOT = Path(__file__).resolve().parents[1]
PLUGIN = ROOT / "wordpress-plugin" / "jps-ai-admission-agent"

REQUIRED_FILES = [
    "jps-ai-admission-agent.php",
    "includes/class-jps-agent-rag.php",
    "includes/class-jps-agent-retriever.php",
    "includes/class-jps-agent-ingest.php",
    "includes/class-jps-agent-extractor.php",
    "includes/class-jps-agent-chunker.php",
    "includes/class-jps-agent-embeddings.php",
    "includes/class-jps-agent-llm.php",
    "includes/class-jps-agent-tools.php",
    "includes/class-jps-agent-conversation.php",
    "includes/class-jps-agent-db.php",
    "includes/class-jps-agent-settings.php",
    "admin/views/documents.php",
    "data/knowledge.json",
]


class PluginFileTests(unittest.TestCase):
    def test_required_files_exist(self):
        for relative in REQUIRED_FILES:
            self.assertTrue((PLUGIN / relative).exists(), relative)

    def test_widget_has_no_secrets(self):
        js = (PLUGIN / "public/js/chat-widget.js").read_text(encoding="utf-8")
        self.assertNotIn("api_key", js)
        self.assertNotIn("anthropic", js.lower())
        self.assertIn("session_id", js)

    def test_default_provider_is_mock(self):
        settings = (PLUGIN / "includes/class-jps-agent-settings.php").read_text(encoding="utf-8")
        self.assertIn("'llm_provider' => 'mock'", settings)

    def test_knowledge_does_not_invent_fees(self):
        knowledge = json.loads((PLUGIN / "data/knowledge.json").read_text(encoding="utf-8"))
        self.assertIn("will not guess fees", knowledge["missing"]["fees"]["answer_en"].lower())


if __name__ == "__main__":
    unittest.main()
