#include "Locator.h"

#include "World/Level/LevelGen/Biome/BiomeChunkGenDataRegistry.h"
#include "World/Level/LevelGen/Biome/BiomeSearch.h"
#include "World/Level/LevelGen/DimensionFactory.h"
#include "World/Level/LevelGen/Structure/JigsawStructures.h"
#include "World/Level/LevelGen/Structure/StructureFeature.h"

namespace {
    // the jigsaw structures (trial chambers, trail ruins...) register their features as their sets load
    const StructureFeature *findFeature(const std::string &name) {
        JigsawStructures::get();
        return StructureFeature::get(name);
    }

    // the game searches once more from a little further when the first search finds nothing
    const int32_t RETRY_OFFSET = 32;
}

Locator::Locator(int64_t seed) : mSeed(seed) {
    BiomeChunkGenDataRegistry::initialize();
}

const ChunkGenerator &Locator::_generator(DimensionType dimension) {
    std::unique_ptr<ChunkGenerator> &generator = mGenerators[dimension];
    if (generator == nullptr)
        generator = DimensionFactory::createGenerator(dimension, mSeed);
    return *generator;
}

std::optional<LocateResult> Locator::structure(const std::string &name, DimensionType dimension, int32_t x,
                                               int32_t z) {
    const StructureFeature *feature = findFeature(name);
    if (feature == nullptr || feature->getDimension() != dimension)
        return std::nullopt;

    StructureChunkPos start;
    if (!feature->findNearest(_generator(dimension), x, z, start))
        return std::nullopt;
    return LocateResult{start.x * 16 + feature->getBlockOffset(), 0, start.z * 16 + feature->getBlockOffset()};
}

std::optional<LocateResult> Locator::biome(const std::string &name, DimensionType dimension, int32_t x, int32_t y,
                                           int32_t z) {
    const int32_t biomeId = BiomeChunkGenDataRegistry::getBiomeId(name);
    if (biomeId < 0)
        return std::nullopt;

    const ChunkGenerator &generator = _generator(dimension);
    BiomeSearch::Result result = BiomeSearch::findNearest(generator, Vector3i(x, y, z), biomeId);
    if (!result.mFound)
        result = BiomeSearch::findNearest(
                generator, Vector3i(x + RETRY_OFFSET, y + RETRY_OFFSET, z + RETRY_OFFSET), biomeId);
    if (!result.mFound)
        return std::nullopt;
    return LocateResult{result.mPosition.x, result.mPosition.y, result.mPosition.z};
}

std::optional<DimensionType> Locator::structureDimension(const std::string &name) {
    const StructureFeature *feature = findFeature(name);
    if (feature == nullptr)
        return std::nullopt;
    return feature->getDimension();
}

std::vector<std::string> Locator::structureNames() {
    JigsawStructures::get();
    std::vector<std::string> names;
    for (const StructureFeature *feature: StructureFeature::getAll())
        names.push_back(feature->getName());
    return names;
}

std::vector<std::string> Locator::biomeNames() {
    BiomeChunkGenDataRegistry::initialize();
    return BiomeChunkGenDataRegistry::getBiomeNames();
}
