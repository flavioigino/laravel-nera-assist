<?php
return ['enabled'=>env('NERA_COGNITION_ENABLED',true),'port'=>(int)env('NERA_LOCAL_MODEL_PORT',11434),'embedding'=>env('NERA_EMBEDDING_MODEL','nomic-embed-text'),'generator'=>env('NERA_GENERATION_MODEL','qwen2.5:7b'),'minimum'=>0.75];
