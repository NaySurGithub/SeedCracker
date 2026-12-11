#pragma once

#include "World/Level/Dimension/Dimension.h"
#include "World/Level/LevelGen/ChunkGenerator.h"

#include <cstdint>
#include <map>
#include <memory>
#include <optional>
#include <string>
#include <vector>

// a found position, in blocks
struct LocateResult {
    int32_t x = 0;
    int32_t y = 0;
    int32_t z = 0;
};

// answers /locate the way the game does, from the seed alone: one generator per dimension, built on first use
class Locator {
public:
    explicit Locator(int64_t seed);

    std::optional<LocateResult> structure(const std::string &name, DimensionType dimension, int32_t x, int32_t z);

    std::optional<LocateResult> biome(const std::string &name, DimensionType dimension, int32_t x, int32_t y,
                                      int32_t z);

    // the dimension a structure generates in, empty for an unknown name
    static std::optional<DimensionType> structureDimension(const std::string &name);

    static std::vector<std::string> structureNames();

    static std::vector<std::string> biomeNames();

private:
    const ChunkGenerator &_generator(DimensionType dimension);

    int64_t mSeed;
    std::map<DimensionType, std::unique_ptr<ChunkGenerator>> mGenerators;
};
