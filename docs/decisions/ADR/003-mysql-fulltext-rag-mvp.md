# ADR-003: MySQL FULLTEXT Retrieval for MVP Knowledge Base RAG

- **Status:** Accepted
- **Context:** The AI assistant needs to retrieve relevant tenant Knowledge Base chunks without sending the entire KB in every prompt or introducing external vector DB infrastructure on Laragon.
- **Decision:** Chunk published KB documents into `knowledge_chunks` and index `title` + `content` with a MySQL `FULLTEXT` index, always filtered by `tenant_id` and `is_published = 1`, with a `LIKE` keyword fallback for short Vietnamese queries.
- **Alternatives Considered:** Qdrant/Pinecone + embedding API (adds external service dependency and latency for MVP).
- **Consequences:** Zero extra infrastructure on Laragon, deterministic tenant filtering in SQL, and a modular `KnowledgeRetrievalInterface` that can later be swapped for vector search without changing `AiOrchestrator`.

